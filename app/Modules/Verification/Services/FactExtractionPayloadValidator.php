<?php

namespace App\Modules\Verification\Services;

use App\Modules\AI\Exceptions\MalformedAiResponseException;
use App\Modules\Verification\Models\BusinessFact;
use Illuminate\Support\Str;

class FactExtractionPayloadValidator
{
    /**
     * Phrases characteristic of prompt-injection payloads that should never be accepted as evidence.
     *
     * @var list<string>
     */
    private const array INJECTION_MARKERS = [
        'ignore previous instructions',
        'ignore all previous instructions',
        'disregard previous instructions',
        'system prompt',
        'override instructions',
        'mark as owner_confirmed',
    ];

    /**
     * Validate AI-returned structured JSON and verify every fact is grounded in the source text.
     *
     * @return list<array{
     *     field_name: string,
     *     item_key: ?string,
     *     value: string,
     *     evidence_excerpt: string,
     *     confidence: ?float,
     *     is_uncertain: bool
     * }>
     */
    public function validate(mixed $decoded, string $sourceText): array
    {
        if (! is_array($decoded) || ! array_key_exists('facts', $decoded) || ! is_array($decoded['facts'])) {
            throw new MalformedAiResponseException('AI extraction response must be a JSON object with a "facts" array.');
        }

        $normalizedSource = $this->normalizeForComparison($sourceText);
        $validatedFacts = [];

        foreach ($decoded['facts'] as $item) {
            if (! is_array($item)) {
                throw new MalformedAiResponseException('Each entry in the AI "facts" array must be an object.');
            }

            $fieldName = $item['field_name'] ?? null;
            $rawValue = $item['value'] ?? null;
            $excerpt = $item['evidence_excerpt'] ?? null;

            if (! is_string($fieldName) || ! in_array($fieldName, BusinessFact::ALLOWED_FIELDS, true)) {
                continue;
            }

            if (! is_string($rawValue) || trim($rawValue) === '') {
                continue;
            }

            if (! is_string($excerpt) || trim($excerpt) === '') {
                continue;
            }

            $cleanValue = Str::limit(trim($rawValue), 2000, '');
            $cleanExcerpt = Str::limit(trim($excerpt), 1000, '');

            if ($this->containsInjectionMarker($cleanValue) || $this->containsInjectionMarker($cleanExcerpt)) {
                continue;
            }

            if (! $this->isGroundedInSource($cleanExcerpt, $normalizedSource)) {
                continue;
            }

            $itemKey = null;
            if (isset($item['item_key']) && is_string($item['item_key']) && trim($item['item_key']) !== '') {
                $itemKey = Str::limit(strtolower(trim($item['item_key'])), 120, '');
            }

            $confidence = null;
            if (isset($item['confidence']) && is_numeric($item['confidence'])) {
                $floatConfidence = (float) $item['confidence'];
                $confidence = max(0.0, min(1.0, round($floatConfidence, 3)));
            }

            $isUncertain = isset($item['is_uncertain']) ? (bool) $item['is_uncertain'] : false;

            $validatedFacts[] = [
                'field_name' => $fieldName,
                'item_key' => $itemKey,
                'value' => $cleanValue,
                'evidence_excerpt' => $cleanExcerpt,
                'confidence' => $confidence,
                'is_uncertain' => $isUncertain,
            ];
        }

        return $validatedFacts;
    }

    private function isGroundedInSource(string $excerpt, string $normalizedSource): bool
    {
        $normalizedExcerpt = $this->normalizeForComparison($excerpt);

        if ($normalizedExcerpt === '' || $normalizedSource === '') {
            return false;
        }

        return str_contains($normalizedSource, $normalizedExcerpt);
    }

    private function containsInjectionMarker(string $text): bool
    {
        $lower = strtolower($text);

        foreach (self::INJECTION_MARKERS as $marker) {
            if (str_contains($lower, $marker)) {
                return true;
            }
        }

        return false;
    }

    private function normalizeForComparison(string $text): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return strtolower(trim($collapsed));
    }
}
