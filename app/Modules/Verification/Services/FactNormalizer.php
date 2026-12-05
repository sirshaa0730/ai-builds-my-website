<?php

namespace App\Modules\Verification\Services;

class FactNormalizer
{
    private const array STREET_ABBREVIATIONS = [
        'street' => 'st',
        'avenue' => 'ave',
        'road' => 'rd',
        'boulevard' => 'blvd',
        'drive' => 'dr',
        'lane' => 'ln',
        'suite' => 'ste',
        'north' => 'n',
        'south' => 's',
        'east' => 'e',
        'west' => 'w',
    ];

    public function normalize(string $fieldName, string $value): string
    {
        $trimmed = trim($value);

        return match ($fieldName) {
            'phone' => $this->normalizePhone($trimmed),
            'email' => strtolower($trimmed),
            'website', 'social_link' => $this->normalizeUrl($trimmed),
            'address' => $this->normalizeAddress($trimmed),
            'price' => $this->normalizePrice($trimmed),
            default => $this->normalizeGeneralText($trimmed),
        };
    }

    private function normalizePhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? $value;

        return $digits !== '' ? $digits : $this->normalizeGeneralText($value);
    }

    private function normalizeUrl(string $value): string
    {
        $candidate = str_contains($value, '://') ? $value : 'https://'.$value;
        $parts = parse_url($candidate);

        if (! is_array($parts) || ! isset($parts['host'])) {
            return strtolower($value);
        }

        $host = strtolower((string) $parts['host']);
        $host = preg_replace('/^www\./', '', $host) ?? $host;
        $path = rtrim((string) ($parts['path'] ?? ''), '/');
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return strtolower($host.$path.$query);
    }

    private function normalizeAddress(string $value): string
    {
        $lower = strtolower($value);
        $noPunctuation = preg_replace('/[.,#]+/', ' ', $lower) ?? $lower;
        $tokens = preg_split('/\s+/', trim($noPunctuation)) ?: [];

        $normalizedTokens = array_map(
            fn (string $token): string => self::STREET_ABBREVIATIONS[$token] ?? $token,
            $tokens,
        );

        return implode(' ', $normalizedTokens);
    }

    private function normalizePrice(string $value): string
    {
        if (preg_match('/(\d+(?:[.,]\d{1,2})?)/', $value, $matches) === 1) {
            $numeric = str_replace(',', '', $matches[1]);

            return number_format((float) $numeric, 2, '.', '');
        }

        return $this->normalizeGeneralText($value);
    }

    private function normalizeGeneralText(string $value): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return strtolower(trim($collapsed));
    }
}
