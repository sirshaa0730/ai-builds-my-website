<?php

namespace App\Modules\Research\Actions;

use App\Modules\AI\Exceptions\MalformedAiResponseException;
use App\Modules\AI\Exceptions\MissingGeminiConfigurationException;
use App\Modules\Business\Models\Business;
use App\Modules\Research\DTOs\SearchResultItem;
use App\Modules\Research\Models\ResearchRun;
use App\Modules\Research\Services\BusinessIdentityMatcher;
use App\Modules\Research\Services\Providers\ConfigurableResearchRegistry;
use App\Modules\Research\Services\SearchQueryBuilder;
use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Sources\Services\SafeWebsiteFetcher;
use App\Modules\Verification\Actions\RunBusinessVerification;
use App\Modules\Verification\Models\ClarificationQuestion;
use Illuminate\Support\Str;
use Throwable;

class DiscoverBusinessSources
{
    public function __construct(
        private readonly ConfigurableResearchRegistry $registry,
        private readonly SearchQueryBuilder $queryBuilder,
        private readonly BusinessIdentityMatcher $identityMatcher,
        private readonly SafeWebsiteFetcher $websiteFetcher,
        private readonly RunBusinessVerification $runVerification,
    ) {}

    public function execute(
        Business $business,
        ?string $focusQuery = null,
        ?int $userId = null,
        bool $extractFacts = true,
    ): ResearchRun {
        $queries = $this->queryBuilder->build($business, $focusQuery);

        $run = new ResearchRun;
        $run->business_id = $business->id;
        $run->initiated_by = $userId;
        $run->search_query = Str::limit($queries[0] ?? $business->name, 500, '');
        $run->status = ResearchRun::STATUS_PENDING;
        $run->started_at = now();
        $run->save();

        $providerStatuses = [];
        $allItems = [];

        foreach ($this->registry->enabledProviders() as $provider) {
            try {
                $outcome = $provider->search($business, $queries);
                $providerStatuses[$outcome->providerKey] = [
                    'label' => $outcome->providerLabel,
                    'status' => $outcome->status,
                    'message' => $outcome->message,
                    'count' => count($outcome->items),
                ];

                foreach ($outcome->items as $item) {
                    $allItems[] = $item;
                }
            } catch (Throwable $exception) {
                $providerStatuses[$provider->key()] = [
                    'label' => $provider->label(),
                    'status' => 'error',
                    'message' => Str::limit($exception->getMessage(), 200),
                    'count' => 0,
                ];
            }
        }

        // Include owner-provided website_url for page & subpage discovery if valid
        if (filled($business->website_url) && $this->websiteFetcher->validatePublicUrl((string) $business->website_url) === null) {
            $allItems[] = new SearchResultItem(
                url: (string) $business->website_url,
                title: "{$business->name} — Official Website",
                snippet: 'Owner-provided website URL scanned for key informational subpages.',
                provider: 'owner_profile_site',
                sourceType: BusinessSource::TYPE_DISCOVERED_WEB_PAGE,
                searchQuery: $run->search_query,
                retrievedAt: now(),
                shouldFetchPage: true,
                structuredText: null,
                metadata: ['city' => $business->city, 'country' => $business->country],
            );
        }

        $dedupedItems = $this->deduplicateItems($allItems);
        $discoveredCount = 0;
        $ambiguousCount = 0;
        $fetchedCount = 0;
        $crawlSubpageQueue = [];

        foreach ($dedupedItems as $item) {
            $match = $this->identityMatcher->evaluate($business, $item, $dedupedItems);

            if (! $match['is_relevant']) {
                continue;
            }

            $source = $this->findExistingSourceByUrl($business, $item->url) ?? new BusinessSource;
            $isNew = ! $source->exists;

            if ($source->exists && $source->identity_status === BusinessSource::IDENTITY_REJECTED) {
                continue;
            }

            if ($source->exists && $source->discovery_origin === BusinessSource::ORIGIN_MANUAL && $source->extraction_status === BusinessSource::STATUS_PROCESSED) {
                // Keep manual source untouched, but if it is an official website URL we can still crawl discovered subpages
                if ($item->shouldFetchPage && count($crawlSubpageQueue) === 0 && $match['identity_status'] === BusinessSource::IDENTITY_HIGH_MATCH) {
                    $fetchPreview = $this->websiteFetcher->fetchWithMetadata($item->url, true);
                    foreach ($fetchPreview['links'] as $subLink) {
                        $crawlSubpageQueue[] = ['url' => $subLink, 'title' => $item->title, 'provider' => 'website_crawl'];
                    }
                }

                continue;
            }

            $source->business_id = $business->id;
            $source->source_type = $item->sourceType;
            $source->source_url = $this->normalizeUrl($item->url) ?? $item->url;
            $source->page_title = Str::limit($item->title, 500, '');
            $source->discovery_origin = $source->exists && $source->discovery_origin === BusinessSource::ORIGIN_MANUAL
                ? BusinessSource::ORIGIN_MANUAL
                : BusinessSource::ORIGIN_WEB_SEARCH;
            $source->discovery_provider = $item->provider;
            $source->search_query = Str::limit($item->searchQuery, 500, '');
            $source->retrieved_at = $item->retrievedAt;
            $source->identity_status = $source->exists && $source->identity_status === BusinessSource::IDENTITY_CONFIRMED
                ? BusinessSource::IDENTITY_CONFIRMED
                : $match['identity_status'];
            $source->provider_metadata = array_merge($item->metadata, [
                'snippet' => $item->snippet,
                'identity_reason' => $match['reason'],
            ]);

            if ($source->identity_status === BusinessSource::IDENTITY_AMBIGUOUS) {
                $ambiguousCount++;
                // Check SSRF safety even before deferring fetch on ambiguous results
                $ssrfError = $this->websiteFetcher->validatePublicUrl($item->url);
                if ($ssrfError !== null) {
                    $source->extraction_status = BusinessSource::STATUS_BLOCKED;
                    $source->extraction_error = $ssrfError;
                } else {
                    $source->extraction_status = BusinessSource::STATUS_STORED;
                    $source->extraction_error = null;
                    $meta = $source->provider_metadata;
                    $meta['deferred_structured_text'] = $item->structuredText;
                    $source->provider_metadata = $meta;
                }
            } elseif ($item->shouldFetchPage) {
                $fetch = $this->websiteFetcher->fetchWithMetadata($item->url, true);
                $source->extraction_status = $fetch['status'];
                $source->extracted_text = $fetch['text'];
                $source->extraction_error = $fetch['error'];
                $source->page_title = Str::limit($fetch['title'] ?: $item->title, 500, '');
                $source->processed_at = $fetch['status'] === BusinessSource::STATUS_PROCESSED ? now() : null;

                if ($fetch['status'] === BusinessSource::STATUS_PROCESSED) {
                    $fetchedCount++;
                    foreach ($fetch['links'] as $subLink) {
                        $crawlSubpageQueue[] = [
                            'url' => $subLink,
                            'title' => $source->page_title ?: $business->name,
                            'provider' => $item->provider,
                        ];
                    }
                }
            } else {
                $ssrfError = $this->websiteFetcher->validatePublicUrl($item->url);
                if ($ssrfError !== null) {
                    $source->extraction_status = BusinessSource::STATUS_BLOCKED;
                    $source->extraction_error = $ssrfError;
                } else {
                    $source->extraction_status = filled($item->structuredText) ? BusinessSource::STATUS_PROCESSED : BusinessSource::STATUS_STORED;
                    $source->extracted_text = $item->structuredText;
                    $source->processed_at = filled($item->structuredText) ? now() : null;
                }
            }

            $source->save();

            if ($isNew) {
                $discoveredCount++;
            }

            if ($source->identity_status === BusinessSource::IDENTITY_AMBIGUOUS) {
                $this->ensureIdentityClarification($business, $source, $match['reason']);
            }
        }

        // Safely crawl up to N same-origin informational subpages (/about, /contact, /menu, /services, etc.)
        $maxCrawl = max(0, (int) config('services.research.max_crawl_subpages', 3));
        $crawled = 0;

        foreach ($crawlSubpageQueue as $sub) {
            if ($crawled >= $maxCrawl) {
                break;
            }

            $subUrl = (string) $sub['url'];
            if ($this->findExistingSourceByUrl($business, $subUrl) !== null) {
                continue;
            }

            $fetch = $this->websiteFetcher->fetchWithMetadata($subUrl, false);
            $subSource = new BusinessSource;
            $subSource->business_id = $business->id;
            $subSource->source_type = BusinessSource::TYPE_DISCOVERED_WEB_PAGE;
            $subSource->source_url = $this->normalizeUrl($subUrl) ?? $subUrl;
            $subSource->page_title = Str::limit($fetch['title'] ?: ($sub['title'].' — Subpage'), 500, '');
            $subSource->discovery_origin = BusinessSource::ORIGIN_SITE_CRAWL;
            $subSource->discovery_provider = $sub['provider'];
            $subSource->search_query = $run->search_query;
            $subSource->identity_status = BusinessSource::IDENTITY_HIGH_MATCH;
            $subSource->extraction_status = $fetch['status'];
            $subSource->extracted_text = $fetch['text'];
            $subSource->extraction_error = $fetch['error'];
            $subSource->processed_at = $fetch['status'] === BusinessSource::STATUS_PROCESSED ? now() : null;
            $subSource->retrieved_at = now();
            $subSource->provider_metadata = ['identity_reason' => 'Same-origin informational page linked from verified website.'];
            $subSource->save();

            $discoveredCount++;
            if ($fetch['status'] === BusinessSource::STATUS_PROCESSED) {
                $fetchedCount++;
            }
            $crawled++;
        }

        $factsExtracted = 0;
        if ($extractFacts) {
            try {
                $verification = $this->runVerification->execute($business);
                $factsExtracted = $verification['facts_ingested'];
            } catch (MissingGeminiConfigurationException|MalformedAiResponseException $exception) {
                $run->error_message = Str::limit($exception->getMessage(), 500, '');
            }
        }

        $hasOkProvider = collect($providerStatuses)->contains(fn ($p) => in_array($p['status'] ?? '', ['ok', 'empty'], true));
        $hasErrorProvider = collect($providerStatuses)->contains(fn ($p) => in_array($p['status'] ?? '', ['error', 'quota_exceeded', 'unavailable'], true));

        $run->provider_statuses = $providerStatuses;
        $run->discovered_count = $discoveredCount;
        $run->ambiguous_count = $ambiguousCount;
        $run->fetched_count = $fetchedCount;
        $run->facts_extracted_count = $factsExtracted;
        $run->status = $hasOkProvider
            ? ($hasErrorProvider || $run->error_message !== null ? ResearchRun::STATUS_PARTIAL : ResearchRun::STATUS_COMPLETED)
            : ($discoveredCount > 0 ? ResearchRun::STATUS_PARTIAL : ResearchRun::STATUS_FAILED);
        $run->completed_at = now();
        $run->save();

        return $run;
    }

    /**
     * @param  list<SearchResultItem>  $items
     * @return list<SearchResultItem>
     */
    private function deduplicateItems(array $items): array
    {
        $seen = [];
        $unique = [];

        foreach ($items as $item) {
            $key = $this->normalizeUrl($item->url) ?? strtolower(trim($item->url));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $item;
        }

        return $unique;
    }

    private function findExistingSourceByUrl(Business $business, string $url): ?BusinessSource
    {
        $normalized = $this->normalizeUrl($url);
        if ($normalized === null) {
            return null;
        }

        return $business->sources()
            ->whereNotNull('source_url')
            ->get()
            ->first(fn (BusinessSource $src): bool => $this->normalizeUrl((string) $src->source_url) === $normalized);
    }

    private function normalizeUrl(string $url): ?string
    {
        $trimmed = trim($url);
        $parts = parse_url($trimmed);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) $parts['scheme']);
        $host = strtolower((string) $parts['host']);
        $path = rtrim((string) ($parts['path'] ?? ''), '/');
        $query = isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '';

        return "{$scheme}://{$host}".($path !== '' ? $path : '').$query;
    }

    private function ensureIdentityClarification(Business $business, BusinessSource $source, string $reason): void
    {
        $exists = ClarificationQuestion::query()
            ->where('business_id', $business->id)
            ->where('question_type', ClarificationQuestion::TYPE_IDENTITY_AMBIGUITY)
            ->where('business_source_id', $source->id)
            ->where('status', ClarificationQuestion::STATUS_PENDING)
            ->exists();

        if ($exists) {
            return;
        }

        $label = $source->page_title ?: $source->source_url;

        $question = new ClarificationQuestion;
        $question->business_id = $business->id;
        $question->business_source_id = $source->id;
        $question->question_type = ClarificationQuestion::TYPE_IDENTITY_AMBIGUITY;
        $question->question_text = "Confirm whether discovered source \"{$label}\" ({$source->source_url}) belongs to {$business->name} in {$business->city}: {$reason}";
        $question->options_json = [
            'source_id' => $source->id,
            'source_url' => $source->source_url,
            'page_title' => $source->page_title,
        ];
        $question->status = ClarificationQuestion::STATUS_PENDING;
        $question->save();
    }
}
