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

class OpenStreetMapNominatimProvider implements WebSearchProviderInterface
{
    private const string ENDPOINT = 'https://nominatim.openstreetmap.org/search';

    public function __construct(
        private readonly SafeWebsiteFetcher $websiteFetcher,
    ) {}

    public function key(): string
    {
        return 'openstreetmap_nominatim';
    }

    public function label(): string
    {
        return 'OpenStreetMap Nominatim';
    }

    public function isEnabled(): bool
    {
        return (bool) config('services.research.nominatim_enabled', true);
    }

    public function search(Business $business, array $queries): ProviderSearchOutcome
    {
        $primaryQuery = $queries[0] ?? trim("{$business->name}, {$business->city}");
        $userAgent = (string) config('services.research.user_agent', 'AIBuildsMyWebsiteResearch/1.0 (+https://example.invalid)');

        try {
            $response = Http::withHeaders([
                'User-Agent' => $userAgent,
                'Accept' => 'application/json',
            ])
                ->connectTimeout(5)
                ->timeout(12)
                ->get(self::ENDPOINT, [
                    'q' => $primaryQuery,
                    'format' => 'jsonv2',
                    'addressdetails' => 1,
                    'extratags' => 1,
                    'namedetails' => 1,
                    'limit' => 5,
                ]);
        } catch (Throwable $exception) {
            return new ProviderSearchOutcome(
                $this->key(),
                $this->label(),
                'error',
                'OpenStreetMap Nominatim unreachable: '.Str::limit($exception->getMessage(), 150),
            );
        }

        if (! $response->successful()) {
            return new ProviderSearchOutcome(
                $this->key(),
                $this->label(),
                'error',
                "OpenStreetMap Nominatim returned HTTP {$response->status()}.",
            );
        }

        $rows = $response->json();
        if (! is_array($rows) || $rows === []) {
            return new ProviderSearchOutcome(
                $this->key(),
                $this->label(),
                'empty',
                'No matching directory entries found in OpenStreetMap for query.',
            );
        }

        $items = [];
        $now = now();

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $osmType = (string) ($row['osm_type'] ?? 'node');
            $osmId = (string) ($row['osm_id'] ?? '');
            if ($osmId === '') {
                continue;
            }

            $osmUrl = "https://www.openstreetmap.org/{$osmType}/{$osmId}";
            $displayName = trim((string) ($row['display_name'] ?? $business->name));
            $extra = is_array($row['extratags'] ?? null) ? $row['extratags'] : [];
            $address = is_array($row['address'] ?? null) ? $row['address'] : [];

            $website = $extra['website'] ?? $extra['contact:website'] ?? null;
            $phone = $extra['phone'] ?? $extra['contact:phone'] ?? null;
            $email = $extra['email'] ?? $extra['contact:email'] ?? null;
            $hours = $extra['opening_hours'] ?? null;
            $city = $address['city'] ?? $address['town'] ?? $address['village'] ?? $address['municipality'] ?? null;
            $country = $address['country'] ?? null;

            $lines = [
                'Source Directory: OpenStreetMap Nominatim',
                'Listing Name: '.($row['name'] ?? $business->name),
                "Address: {$displayName}",
            ];
            if (is_string($phone) && $phone !== '') {
                $lines[] = "Phone: {$phone}";
            }
            if (is_string($email) && $email !== '') {
                $lines[] = "Email: {$email}";
            }
            if (is_string($hours) && $hours !== '') {
                $lines[] = "Opening Hours: {$hours}";
            }
            if (is_string($website) && $website !== '') {
                $lines[] = "Listed Website: {$website}";
            }

            $structuredText = implode("\n", $lines);

            $items[] = new SearchResultItem(
                url: $osmUrl,
                title: Str::limit((string) ($row['name'] ?: $displayName), 300, ''),
                snippet: Str::limit($displayName, 400, ''),
                provider: $this->key(),
                sourceType: BusinessSource::TYPE_DIRECTORY_LISTING,
                searchQuery: $primaryQuery,
                retrievedAt: $now,
                shouldFetchPage: false,
                structuredText: $structuredText,
                metadata: [
                    'display_name' => $displayName,
                    'city' => is_string($city) ? $city : null,
                    'state' => is_string($address['state'] ?? null) ? $address['state'] : null,
                    'country' => is_string($country) ? $country : null,
                    'website' => is_string($website) ? $website : null,
                    'phone' => is_string($phone) ? $phone : null,
                    'opening_hours' => is_string($hours) ? $hours : null,
                    'osm_type' => $osmType,
                    'osm_id' => $osmId,
                ],
            );

            if (is_string($website) && trim($website) !== '' && $this->websiteFetcher->validatePublicUrl($website) === null) {
                $items[] = new SearchResultItem(
                    url: trim($website),
                    title: Str::limit((string) ($row['name'] ?: $business->name).' — Official Website', 300, ''),
                    snippet: "Website discovered from OpenStreetMap listing ({$displayName}).",
                    provider: $this->key(),
                    sourceType: BusinessSource::TYPE_DISCOVERED_WEB_PAGE,
                    searchQuery: $primaryQuery,
                    retrievedAt: $now,
                    shouldFetchPage: true,
                    structuredText: null,
                    metadata: [
                        'discovered_via' => $osmUrl,
                        'display_name' => $displayName,
                        'city' => is_string($city) ? $city : null,
                        'country' => is_string($country) ? $country : null,
                    ],
                );
            }
        }

        return new ProviderSearchOutcome(
            $this->key(),
            $this->label(),
            $items !== [] ? 'ok' : 'empty',
            'Discovered '.count($items).' item(s) via OpenStreetMap Nominatim.',
            $items,
        );
    }
}
