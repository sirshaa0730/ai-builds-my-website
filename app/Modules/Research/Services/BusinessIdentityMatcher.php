<?php

namespace App\Modules\Research\Services;

use App\Modules\Business\Models\Business;
use App\Modules\Research\DTOs\SearchResultItem;
use App\Modules\Sources\Models\BusinessSource;
use Illuminate\Support\Str;

class BusinessIdentityMatcher
{
    /**
     * Evaluate whether a discovered search result unambiguously matches the target business,
     * is ambiguous (multiple similarly named entities / unverified city), or mismatches location/name.
     *
     * @param  list<SearchResultItem>  $allResults
     * @return array{identity_status: string, reason: string, is_relevant: bool}
     */
    public function evaluate(Business $business, SearchResultItem $item, array $allResults): array
    {
        $knownHost = $this->extractHost($business->website_url);
        $itemHost = $this->extractHost($item->url);

        if ($knownHost !== null && $itemHost !== null && $this->hostsMatch($knownHost, $itemHost)) {
            return [
                'identity_status' => BusinessSource::IDENTITY_HIGH_MATCH,
                'reason' => "Domain matches owner-provided website ({$knownHost}).",
                'is_relevant' => true,
            ];
        }

        $haystack = strtolower(trim(implode(' ', array_filter([
            $item->title,
            $item->snippet,
            $item->metadata['display_name'] ?? null,
            $item->metadata['city'] ?? null,
            $item->metadata['state'] ?? null,
            $item->metadata['country'] ?? null,
            $item->structuredText,
        ]))));

        $nameMatched = $this->nameMatches((string) $business->name, $item->title.' '.($item->metadata['display_name'] ?? '').' '.$item->snippet);
        if (! $nameMatched) {
            return [
                'identity_status' => BusinessSource::IDENTITY_AMBIGUOUS,
                'reason' => 'Result title or summary only partially relates to the business name.',
                'is_relevant' => false,
            ];
        }

        $targetCity = strtolower(trim((string) $business->city));
        $targetCountry = strtolower(trim((string) $business->country));

        $cityMatched = $targetCity === '' || str_contains($haystack, $targetCity);
        $countryMatched = $targetCountry === '' || str_contains($haystack, $targetCountry);

        // If provider explicitly supplies another city/country that disagrees with target business, mark ambiguous
        $resultCity = strtolower(trim((string) ($item->metadata['city'] ?? '')));
        if ($resultCity !== '' && $targetCity !== '' && ! str_contains($resultCity, $targetCity) && ! str_contains($targetCity, $resultCity)) {
            return [
                'identity_status' => BusinessSource::IDENTITY_AMBIGUOUS,
                'reason' => "Discovered entity lists city \"{$item->metadata['city']}\" instead of \"{$business->city}\".",
                'is_relevant' => true,
            ];
        }

        $resultCountry = strtolower(trim((string) ($item->metadata['country'] ?? '')));
        if ($resultCountry !== '' && $targetCountry !== '' && ! str_contains($resultCountry, $targetCountry) && ! str_contains($targetCountry, $resultCountry)) {
            return [
                'identity_status' => BusinessSource::IDENTITY_AMBIGUOUS,
                'reason' => "Discovered entity lists country \"{$item->metadata['country']}\" instead of \"{$business->country}\".",
                'is_relevant' => true,
            ];
        }

        // Check if multiple distinct directory locations or addresses exist for the same business name
        $distinctDirectoryLocations = [];
        foreach ($allResults as $other) {
            if ($other->sourceType === BusinessSource::TYPE_DIRECTORY_LISTING && isset($other->metadata['display_name'])) {
                $distinctDirectoryLocations[] = strtolower(trim((string) $other->metadata['display_name']));
            }
        }
        $distinctDirectoryLocations = array_values(array_unique(array_filter($distinctDirectoryLocations)));

        if (count($distinctDirectoryLocations) > 1 && $item->sourceType === BusinessSource::TYPE_DIRECTORY_LISTING) {
            return [
                'identity_status' => BusinessSource::IDENTITY_AMBIGUOUS,
                'reason' => 'Multiple directory locations match this business name and location. Owner confirmation is required to select the right branch.',
                'is_relevant' => true,
            ];
        }

        // Require city match (or country match when city is empty) before trusting without confirmation
        if ($targetCity !== '' ? ! $cityMatched : ! $countryMatched) {
            return [
                'identity_status' => BusinessSource::IDENTITY_AMBIGUOUS,
                'reason' => "Location ({$business->city}, {$business->country}) could not be confirmed from this result; marked ambiguous pending owner verification.",
                'is_relevant' => true,
            ];
        }

        return [
            'identity_status' => BusinessSource::IDENTITY_HIGH_MATCH,
            'reason' => "Matched business name and location ({$business->city}).",
            'is_relevant' => true,
        ];
    }

    private function nameMatches(string $businessName, string $candidateText): bool
    {
        $cleanBiz = Str::lower(trim(preg_replace('/[^a-z0-9\s]/i', ' ', $businessName) ?? $businessName));
        $cleanText = Str::lower(trim(preg_replace('/[^a-z0-9\s]/i', ' ', $candidateText) ?? $candidateText));

        if ($cleanBiz === '' || $cleanText === '') {
            return false;
        }

        if (str_contains($cleanText, $cleanBiz)) {
            return true;
        }

        $stopWords = ['the', 'and', 'llc', 'inc', 'ltd', 'co', 'company', 'studio', 'shop', 'cafe', 'bistro'];
        $tokens = array_values(array_filter(
            preg_split('/\s+/', $cleanBiz) ?: [],
            fn (string $t): bool => strlen($t) >= 3 && ! in_array($t, $stopWords, true),
        ));

        if ($tokens === []) {
            $tokens = array_values(array_filter(preg_split('/\s+/', $cleanBiz) ?: []));
        }

        $hits = 0;
        foreach ($tokens as $token) {
            if (str_contains($cleanText, $token)) {
                $hits++;
            }
        }

        return $hits > 0 && $hits >= max(1, (int) ceil(count($tokens) * 0.6));
    }

    private function extractHost(?string $url): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $host = parse_url(trim($url), PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return null;
        }

        return preg_replace('/^www\./', '', strtolower(trim($host))) ?: null;
    }

    private function hostsMatch(string $a, string $b): bool
    {
        return $a === $b || str_ends_with($b, ".{$a}") || str_ends_with($a, ".{$b}");
    }
}
