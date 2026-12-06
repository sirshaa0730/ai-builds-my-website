<?php

namespace App\Modules\Research\Services;

use App\Modules\Business\Models\Business;
use Illuminate\Support\Str;

class SearchQueryBuilder
{
    /**
     * Build focused, location-aware search queries from the business profile and optional focus input.
     *
     * @return list<string>
     */
    public function build(Business $business, ?string $focusQuery = null): array
    {
        $name = trim((string) $business->name);
        $city = trim((string) $business->city);
        $state = trim((string) $business->state);
        $country = trim((string) $business->country);
        $category = trim((string) $business->category);

        $locationParts = array_values(array_filter([$city, $state, $country]));
        $location = implode(', ', $locationParts);

        $queries = [];

        if ($location !== '') {
            $queries[] = "{$name}, {$location}";
        } else {
            $queries[] = $name;
        }

        if ($city !== '' && $name !== '') {
            $queries[] = "{$name} {$city}";
        }

        $cleanFocus = $this->sanitizeFocus($focusQuery);
        if ($cleanFocus !== null) {
            $queries[] = trim("{$name} {$city} {$cleanFocus}");
        } elseif ($category !== '') {
            $queries[] = trim("{$name} {$category} {$city}");
        }

        if (! in_array($name, $queries, true) && $name !== '') {
            $queries[] = $name;
        }

        return array_values(array_unique(array_filter($queries)));
    }

    public function sanitizeFocus(?string $focusQuery): ?string
    {
        if ($focusQuery === null) {
            return null;
        }

        $clean = preg_replace('/[\x00-\x1F\x7F]/', ' ', strip_tags($focusQuery)) ?? $focusQuery;
        $clean = preg_replace('/\s+/', ' ', $clean) ?? $clean;
        $clean = trim($clean);

        return $clean !== '' ? Str::limit($clean, 120, '') : null;
    }
}
