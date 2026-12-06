<?php

namespace App\Modules\Research\Services\Providers;

use App\Modules\Business\Models\Business;
use App\Modules\Research\Contracts\WebSearchProviderInterface;
use App\Modules\Research\DTOs\ProviderSearchOutcome;
use App\Modules\Research\DTOs\SearchResultItem;
use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Sources\Services\SafeWebsiteFetcher;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class WikidataSearchProvider implements WebSearchProviderInterface
{
    private const string ENDPOINT = 'https://www.wikidata.org/w/api.php';

    public function __construct(
        private readonly SafeWebsiteFetcher $websiteFetcher,
    ) {}

    public function key(): string
    {
        return 'wikidata';
    }

    public function label(): string
    {
        return 'Wikidata Knowledge Graph';
    }

    public function isEnabled(): bool
    {
        return (bool) config('services.research.wikidata_enabled', true);
    }

    public function search(Business $business, array $queries): ProviderSearchOutcome
    {
        $query = trim((string) $business->name);
        $userAgent = (string) config('services.research.user_agent', 'AIBuildsMyWebsiteResearch/1.0 (+https://example.invalid)');

        try {
            $searchResp = Http::withHeaders(['User-Agent' => $userAgent, 'Accept' => 'application/json'])
                ->connectTimeout(5)
                ->timeout(10)
                ->get(self::ENDPOINT, [
                    'action' => 'wbsearchentities',
                    'search' => $query,
                    'language' => 'en',
                    'format' => 'json',
                    'limit' => 3,
                ]);
        } catch (Throwable $exception) {
            return new ProviderSearchOutcome(
                $this->key(),
                $this->label(),
                'error',
                'Wikidata search failed: '.Str::limit($exception->getMessage(), 150),
            );
        }

        if (! $searchResp->successful()) {
            return new ProviderSearchOutcome(
                $this->key(),
                $this->label(),
                'error',
                "Wikidata returned HTTP {$searchResp->status()}.",
            );
        }

        $hits = $searchResp->json('search');
        if (! is_array($hits) || $hits === []) {
            return new ProviderSearchOutcome($this->key(), $this->label(), 'empty', 'No Wikidata entities matched query.');
        }

        $ids = array_values(array_filter(array_map(fn ($h) => is_array($h) ? ($h['id'] ?? null) : null, $hits)));
        $entities = [];

        if ($ids !== []) {
            try {
                $detailResp = Http::withHeaders(['User-Agent' => $userAgent, 'Accept' => 'application/json'])
                    ->connectTimeout(5)
                    ->timeout(10)
                    ->get(self::ENDPOINT, [
                        'action' => 'wbgetentities',
                        'ids' => implode('|', $ids),
                        'props' => 'labels|descriptions|claims|sitelinks',
                        'languages' => 'en',
                        'format' => 'json',
                    ]);
                if ($detailResp->successful() && is_array($detailResp->json('entities'))) {
                    $entities = $detailResp->json('entities');
                }
            } catch (Throwable) {
                // Keep search hits without entity claims if detail call times out
            }
        }

        $items = [];
        $now = now();

        foreach ($hits as $hit) {
            if (! is_array($hit) || empty($hit['id'])) {
                continue;
            }

            $id = (string) $hit['id'];
            $entity = is_array($entities[$id] ?? null) ? $entities[$id] : [];
            $label = (string) ($entity['labels']['en']['value'] ?? $hit['label'] ?? $business->name);
            $description = (string) ($entity['descriptions']['en']['value'] ?? $hit['description'] ?? '');
            $officialWebsite = $entity['claims']['P856'][0]['mainsnak']['datavalue']['value'] ?? null;

            $lines = [
                'Source Reference: Wikidata',
                "Entity: {$label} ({$id})",
            ];
            if ($description !== '') {
                $lines[] = "Description: {$description}";
            }
            if (is_string($officialWebsite) && $officialWebsite !== '') {
                $lines[] = "Official Website: {$officialWebsite}";
            }

            $items[] = new SearchResultItem(
                url: "https://www.wikidata.org/wiki/{$id}",
                title: Str::limit($label, 300, ''),
                snippet: Str::limit($description, 400, ''),
                provider: $this->key(),
                sourceType: BusinessSource::TYPE_REFERENCE_ARTICLE,
                searchQuery: $query,
                retrievedAt: $now,
                shouldFetchPage: false,
                structuredText: implode("\n", $lines),
                metadata: [
                    'wikidata_id' => $id,
                    'description' => $description,
                    'website' => is_string($officialWebsite) ? $officialWebsite : null,
                ],
            );

            if (is_string($officialWebsite) && trim($officialWebsite) !== '' && $this->websiteFetcher->validatePublicUrl($officialWebsite) === null) {
                $items[] = new SearchResultItem(
                    url: trim($officialWebsite),
                    title: Str::limit("{$label} — Official Website", 300, ''),
                    snippet: "Official website listed on Wikidata entity {$id}: {$description}",
                    provider: $this->key(),
                    sourceType: BusinessSource::TYPE_DISCOVERED_WEB_PAGE,
                    searchQuery: $query,
                    retrievedAt: $now,
                    shouldFetchPage: true,
                    structuredText: null,
                    metadata: [
                        'discovered_via' => "https://www.wikidata.org/wiki/{$id}",
                        'description' => $description,
                    ],
                );
            }
        }

        return new ProviderSearchOutcome(
            $this->key(),
            $this->label(),
            $items !== [] ? 'ok' : 'empty',
            'Discovered '.count($items).' item(s) via Wikidata.',
            $items,
        );
    }
}
