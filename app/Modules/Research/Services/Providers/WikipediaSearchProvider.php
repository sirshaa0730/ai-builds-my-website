<?php

namespace App\Modules\Research\Services\Providers;

use App\Modules\Business\Models\Business;
use App\Modules\Research\Contracts\WebSearchProviderInterface;
use App\Modules\Research\DTOs\ProviderSearchOutcome;
use App\Modules\Research\DTOs\SearchResultItem;
use App\Modules\Sources\Models\BusinessSource;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class WikipediaSearchProvider implements WebSearchProviderInterface
{
    private const string ENDPOINT = 'https://en.wikipedia.org/w/api.php';

    public function key(): string
    {
        return 'wikipedia';
    }

    public function label(): string
    {
        return 'Wikipedia Public Reference';
    }

    public function isEnabled(): bool
    {
        return (bool) config('services.research.wikipedia_enabled', true);
    }

    public function search(Business $business, array $queries): ProviderSearchOutcome
    {
        $query = $queries[1] ?? $queries[0] ?? trim("{$business->name} {$business->city}");
        $userAgent = (string) config('services.research.user_agent', 'AIBuildsMyWebsiteResearch/1.0 (+https://example.invalid)');

        try {
            $searchResp = Http::withHeaders(['User-Agent' => $userAgent, 'Accept' => 'application/json'])
                ->connectTimeout(5)
                ->timeout(10)
                ->get(self::ENDPOINT, [
                    'action' => 'query',
                    'list' => 'search',
                    'srsearch' => $query,
                    'srlimit' => 2,
                    'format' => 'json',
                ]);
        } catch (Throwable $exception) {
            return new ProviderSearchOutcome(
                $this->key(),
                $this->label(),
                'error',
                'Wikipedia search failed: '.Str::limit($exception->getMessage(), 150),
            );
        }

        if (! $searchResp->successful()) {
            return new ProviderSearchOutcome(
                $this->key(),
                $this->label(),
                'error',
                "Wikipedia returned HTTP {$searchResp->status()}.",
            );
        }

        $hits = $searchResp->json('query.search');
        if (! is_array($hits) || $hits === []) {
            return new ProviderSearchOutcome($this->key(), $this->label(), 'empty', 'No Wikipedia reference articles matched query.');
        }

        $titles = array_values(array_filter(array_map(fn ($h) => is_array($h) ? ($h['title'] ?? null) : null, $hits)));
        $pages = [];

        if ($titles !== []) {
            try {
                $detailResp = Http::withHeaders(['User-Agent' => $userAgent, 'Accept' => 'application/json'])
                    ->connectTimeout(5)
                    ->timeout(10)
                    ->get(self::ENDPOINT, [
                        'action' => 'query',
                        'prop' => 'extracts|info',
                        'inprop' => 'url',
                        'exintro' => 1,
                        'explaintext' => 1,
                        'titles' => implode('|', $titles),
                        'format' => 'json',
                    ]);
                if ($detailResp->successful() && is_array($detailResp->json('query.pages'))) {
                    $pages = $detailResp->json('query.pages');
                }
            } catch (Throwable) {
                // Keep metadata without full extract if detail request fails
            }
        }

        $items = [];
        $now = now();

        foreach ($pages as $page) {
            if (! is_array($page) || empty($page['fullurl'])) {
                continue;
            }

            $title = (string) ($page['title'] ?? $business->name);
            $extract = trim((string) ($page['extract'] ?? ''));

            $items[] = new SearchResultItem(
                url: (string) $page['fullurl'],
                title: Str::limit("{$title} — Wikipedia", 300, ''),
                snippet: Str::limit($extract, 400, ''),
                provider: $this->key(),
                sourceType: BusinessSource::TYPE_REFERENCE_ARTICLE,
                searchQuery: $query,
                retrievedAt: $now,
                shouldFetchPage: false,
                structuredText: $extract !== '' ? "Wikipedia Article: {$title}\n{$extract}" : null,
                metadata: [
                    'pageid' => $page['pageid'] ?? null,
                    'article_title' => $title,
                ],
            );
        }

        return new ProviderSearchOutcome(
            $this->key(),
            $this->label(),
            $items !== [] ? 'ok' : 'empty',
            'Discovered '.count($items).' reference article(s) via Wikipedia.',
            $items,
        );
    }
}
