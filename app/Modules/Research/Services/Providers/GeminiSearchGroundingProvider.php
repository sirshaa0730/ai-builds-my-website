<?php

namespace App\Modules\Research\Services\Providers;

use App\Modules\Business\Models\Business;
use App\Modules\Research\Contracts\WebSearchProviderInterface;
use App\Modules\Research\DTOs\ProviderSearchOutcome;
use App\Modules\Research\DTOs\SearchResultItem;
use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Sources\Services\SafeWebsiteFetcher;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use stdClass;
use Throwable;

class GeminiSearchGroundingProvider implements WebSearchProviderInterface
{
    public function __construct(
        private readonly SafeWebsiteFetcher $websiteFetcher,
    ) {}

    public function key(): string
    {
        return 'gemini_google_search';
    }

    public function label(): string
    {
        return 'Gemini Google Search Grounding';
    }

    public function isEnabled(): bool
    {
        return (bool) config('services.research.gemini_search_enabled', true)
            && trim((string) config('services.gemini.api_key')) !== '';
    }

    public function search(Business $business, array $queries): ProviderSearchOutcome
    {
        $apiKey = trim((string) config('services.gemini.api_key'));
        if ($apiKey === '') {
            return new ProviderSearchOutcome(
                $this->key(),
                $this->label(),
                'unconfigured',
                'GEMINI_API_KEY is not configured.',
            );
        }

        $model = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $endpoint = "{$baseUrl}/models/{$model}:generateContent";
        $queryText = $queries[0] ?? trim("{$business->name} {$business->city} {$business->country}");

        $prompt = "Find authoritative official web sources (official website, public directory listings, verified contact and hours pages) for the business \"{$business->name}\" located in {$business->city}, {$business->country}.";

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ])
                ->connectTimeout(5)
                ->timeout(20)
                ->post($endpoint, [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                    'tools' => [
                        ['google_search' => new stdClass],
                    ],
                ]);
        } catch (Throwable $exception) {
            Log::warning('Gemini Search Grounding request failed.', [
                'business_id' => $business->id,
                'error' => Str::limit($exception->getMessage(), 180),
            ]);

            return new ProviderSearchOutcome(
                $this->key(),
                $this->label(),
                'error',
                'Unable to reach Gemini Google Search Grounding endpoint.',
            );
        }

        if ($response->status() === 429) {
            return new ProviderSearchOutcome(
                $this->key(),
                $this->label(),
                'quota_exceeded',
                'Gemini Google Search Grounding quota/billing limit reached on current plan (HTTP 429); falling back to free open research providers.',
            );
        }

        if (! $response->successful()) {
            $errMsg = $response->json('error.message');

            return new ProviderSearchOutcome(
                $this->key(),
                $this->label(),
                'unavailable',
                'Gemini Search Grounding unavailable (HTTP '.$response->status().'): '.Str::limit((string) $errMsg, 180),
            );
        }

        $chunks = $response->json('candidates.0.groundingMetadata.groundingChunks');
        if (! is_array($chunks) || $chunks === []) {
            return new ProviderSearchOutcome(
                $this->key(),
                $this->label(),
                'empty',
                'Gemini Search Grounding returned no source URLs.',
            );
        }

        $searchQueries = $response->json('candidates.0.groundingMetadata.webSearchQueries') ?? [];
        $effectiveQuery = is_array($searchQueries) && isset($searchQueries[0]) ? (string) $searchQueries[0] : $queryText;

        $items = [];
        $now = now();

        foreach ($chunks as $chunk) {
            if (! is_array($chunk) || ! is_array($chunk['web'] ?? null)) {
                continue;
            }

            $uri = trim((string) ($chunk['web']['uri'] ?? ''));
            $title = trim((string) ($chunk['web']['title'] ?? $business->name));

            if ($uri === '' || $this->websiteFetcher->validatePublicUrl($uri) !== null) {
                continue;
            }

            $items[] = new SearchResultItem(
                url: $uri,
                title: Str::limit($title !== '' ? $title : $uri, 300, ''),
                snippet: "Discovered via Gemini Google Search Grounding for \"{$effectiveQuery}\".",
                provider: $this->key(),
                sourceType: BusinessSource::TYPE_DISCOVERED_WEB_PAGE,
                searchQuery: $effectiveQuery,
                retrievedAt: $now,
                shouldFetchPage: true,
                structuredText: null,
                metadata: [
                    'web_search_queries' => $searchQueries,
                    'grounding_title' => $title,
                ],
            );
        }

        return new ProviderSearchOutcome(
            $this->key(),
            $this->label(),
            $items !== [] ? 'ok' : 'empty',
            'Discovered '.count($items).' grounded web URL(s).',
            $items,
        );
    }
}
