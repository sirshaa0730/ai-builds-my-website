<?php

namespace App\Modules\Verification\Services;

use App\Modules\Business\Models\Business;
use App\Modules\Verification\Models\ClarificationQuestion;

class DuplicateBusinessDetector
{
    public const string CLASSIFICATION_POTENTIAL_DUPLICATE = 'potential_duplicate';

    public const string CLASSIFICATION_CONFIRMED_DUPLICATE = 'confirmed_duplicate';

    public function __construct(
        private readonly FactNormalizer $normalizer,
    ) {}

    /**
     * Detect potential or owner-confirmed duplicate businesses without ever auto-merging.
     *
     * @return list<array{
     *     business: Business,
     *     classification: string,
     *     matching_attributes: list<string>,
     *     reason: string
     * }>
     */
    public function detectFor(Business $business): array
    {
        $candidates = Business::query()
            ->where('id', '!=', $business->id)
            ->get();

        $confirmedIds = ClarificationQuestion::query()
            ->where('business_id', $business->id)
            ->where('question_type', ClarificationQuestion::TYPE_DUPLICATE_BUSINESS)
            ->where('status', ClarificationQuestion::STATUS_ANSWERED)
            ->whereNotNull('related_business_id')
            ->get()
            ->filter(function (ClarificationQuestion $question): bool {
                $answer = strtolower((string) $question->owner_answer);

                return str_contains($answer, 'same') || str_contains($answer, 'duplicate') || $answer === 'yes';
            })
            ->pluck('related_business_id')
            ->all();

        $targetName = $this->normalizeName($business->name);
        $matches = [];

        foreach ($candidates as $candidate) {
            $candidateName = $this->normalizeName($candidate->name);
            $nameSimilar = $this->namesAreSimilar($targetName, $candidateName);

            $matchingAttributes = [];
            if ($nameSimilar) {
                $matchingAttributes[] = 'name';
            }

            if (filled($business->phone) && filled($candidate->phone)
                && $this->normalizer->normalize('phone', $business->phone) === $this->normalizer->normalize('phone', $candidate->phone)
            ) {
                $matchingAttributes[] = 'phone';
            }

            if (filled($business->email) && filled($candidate->email)
                && $this->normalizer->normalize('email', $business->email) === $this->normalizer->normalize('email', $candidate->email)
            ) {
                $matchingAttributes[] = 'email';
            }

            if (filled($business->website_url) && filled($candidate->website_url)
                && $this->normalizer->normalize('website', $business->website_url) === $this->normalizer->normalize('website', $candidate->website_url)
            ) {
                $matchingAttributes[] = 'website_url';
            }

            if (filled($business->address) && filled($candidate->address)
                && $this->normalizer->normalize('address', $business->address) === $this->normalizer->normalize('address', $candidate->address)
            ) {
                $matchingAttributes[] = 'address';
            }

            if (! $nameSimilar && count($matchingAttributes) === 0) {
                continue;
            }

            $sameCity = strtolower(trim($business->city)) === strtolower(trim($candidate->city));
            $sameCountry = strtolower(trim($business->country)) === strtolower(trim($candidate->country));

            if ($sameCity && $sameCountry && $nameSimilar) {
                $matchingAttributes[] = 'city';
            }

            $classification = in_array($candidate->id, $confirmedIds, true)
                ? self::CLASSIFICATION_CONFIRMED_DUPLICATE
                : self::CLASSIFICATION_POTENTIAL_DUPLICATE;

            $reason = $sameCity
                ? "Similar name in {$candidate->city}, {$candidate->country}."
                : "Matching or similar name found in a different city ({$candidate->city}, {$candidate->country}); owner clarification required before associating.";

            $matches[] = [
                'business' => $candidate,
                'classification' => $classification,
                'matching_attributes' => array_values(array_unique($matchingAttributes)),
                'reason' => $reason,
            ];
        }

        return $matches;
    }

    private function normalizeName(string $name): string
    {
        $clean = preg_replace('/[^a-z0-9\s]/', ' ', strtolower($name)) ?? strtolower($name);
        $clean = preg_replace('/\s+/', ' ', $clean) ?? $clean;

        return trim($clean);
    }

    private function namesAreSimilar(string $a, string $b): bool
    {
        if ($a === '' || $b === '') {
            return false;
        }

        if ($a === $b) {
            return true;
        }

        similar_text($a, $b, $percent);

        return $percent >= 85.0;
    }
}
