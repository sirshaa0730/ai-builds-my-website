<?php

namespace App\Modules\Publishing\Services;

use App\Modules\Business\Models\Business;
use App\Modules\Publishing\Exceptions\PublishBlockedException;
use App\Modules\Verification\Models\BusinessFact;
use App\Modules\Verification\Services\FactNormalizer;
use App\Modules\Website\Models\Website;
use App\Modules\Website\Models\WebsiteSection;
use App\Modules\Website\Services\VerifiedWebsiteContextBuilder;
use App\Modules\Website\Services\WebsitePayloadValidator;
use Illuminate\Support\Collection;

class PublishFactualIntegrityGate
{
    private const array FORBIDDEN_KEYS = [
        'awards',
        'certifications',
        'testimonials',
        'reviews',
        'founded_year',
        'history',
    ];

    private const array UNVERIFIED_AI_SENSITIVE_FIELDS = [
        'phone',
        'email',
        'address',
        'business_hours',
        'price',
        'website',
        'social_link',
    ];

    public function __construct(
        private readonly VerifiedWebsiteContextBuilder $contextBuilder,
        private readonly FactNormalizer $normalizer,
        private readonly WebsitePayloadValidator $payloadValidator,
    ) {}

    /**
     * Validate that a website's visible content complies with all verified factual integrity rules.
     *
     * @throws PublishBlockedException
     */
    public function validate(Website $website, Business $business): void
    {
        $visibleSections = $website->sections()
            ->where('is_visible', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        if ($visibleSections->isEmpty()) {
            throw new PublishBlockedException(
                'Cannot publish a website with no visible sections.',
                ['At least one visible section is required before publishing.'],
            );
        }

        $context = $this->contextBuilder->build($business);
        $reasons = [];

        if (! empty($context['conflicted_fields'])) {
            $fields = implode(', ', $context['conflicted_fields']);
            $reasons[] = "Unresolved conflicting facts exist for: {$fields}. Resolve conflicts in the Verification Dashboard before publishing.";
        }

        $allFacts = $business->facts()->get();
        $rejectedFacts = $allFacts->where('verification_status', BusinessFact::STATUS_REJECTED);
        $unverifiedAiFacts = $allFacts->filter(
            fn (BusinessFact $fact): bool => $fact->verification_status === BusinessFact::STATUS_AI_EXTRACTED
                && in_array($fact->field_name, self::UNVERIFIED_AI_SENSITIVE_FIELDS, true),
        );
        $verifiedMaskValues = $this->collectVerifiedMaskValues($allFacts, $rejectedFacts, $context);

        foreach ($visibleSections as $section) {
            $this->validateSection($section, $context, $rejectedFacts, $unverifiedAiFacts, $verifiedMaskValues, $reasons);
        }

        if ($reasons !== []) {
            $uniqueReasons = array_values(array_unique($reasons));

            throw new PublishBlockedException(
                'Publication blocked due to unverified or conflicting factual content: '.implode(' ', $uniqueReasons),
                $uniqueReasons,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  Collection<int, BusinessFact>  $rejectedFacts
     * @param  Collection<int, BusinessFact>  $unverifiedAiFacts
     * @param  list<string>  $verifiedMaskValues
     * @param  list<string>  $reasons
     */
    private function validateSection(
        WebsiteSection $section,
        array $context,
        $rejectedFacts,
        $unverifiedAiFacts,
        array $verifiedMaskValues,
        array &$reasons,
    ): void {
        $label = $section->typeLabel();
        $data = is_array($section->content_data) ? $section->content_data : [];

        foreach (self::FORBIDDEN_KEYS as $forbiddenKey) {
            if (array_key_exists($forbiddenKey, $data) && ! empty($data[$forbiddenKey])) {
                $reasons[] = "Section \"{$label}\" contains unsupported \"{$forbiddenKey}\" claims.";
            }
        }

        if (! empty($data['phone']) && ! $this->matchesAllowed('phone', (string) $data['phone'], $context['allowed_phones'] ?? [])) {
            $reasons[] = "Section \"{$label}\" references an unverified phone number.";
        }

        if (! empty($data['email']) && ! $this->matchesAllowed('email', (string) $data['email'], $context['allowed_emails'] ?? [])) {
            $reasons[] = "Section \"{$label}\" references an unverified email address.";
        }

        if (! empty($data['address']) && ! $this->matchesAllowed('address', (string) $data['address'], $context['allowed_addresses'] ?? [])) {
            $reasons[] = "Section \"{$label}\" references an unverified street address.";
        }

        if (! empty($data['business_hours']) && ! $this->matchesAllowed('business_hours', (string) $data['business_hours'], $context['allowed_hours'] ?? [])) {
            $reasons[] = "Section \"{$label}\" references unverified opening hours.";
        }

        if (! empty($data['website']) && ! $this->matchesAllowed('website', (string) $data['website'], $context['allowed_websites'] ?? [])) {
            $reasons[] = "Section \"{$label}\" references an unverified website URL.";
        }

        $rawCtaUrl = $data['cta_url'] ?? ($data['cta_link'] ?? null);
        if (is_string($rawCtaUrl) && trim($rawCtaUrl) !== '' && $this->payloadValidator->sanitizeCtaUrl($rawCtaUrl, $context) === null) {
            $reasons[] = "Section \"{$label}\" contains an unsafe or unverified CTA link.";
        }

        if (! empty($data['social_links']) && is_array($data['social_links'])) {
            foreach ($data['social_links'] as $link) {
                if (is_string($link) && ! $this->matchesAllowed('social_link', $link, $context['allowed_social_links'] ?? [])) {
                    $reasons[] = "Section \"{$label}\" references an unverified social media link.";
                }
            }
        }

        if (! empty($data['items']) && is_array($data['items'])) {
            $allowedPrices = $context['allowed_prices'] ?? [];
            foreach ($data['items'] as $item) {
                if (! is_array($item) || empty($item['price'])) {
                    continue;
                }

                $rawPrice = (string) $item['price'];
                if (stripos($rawPrice, 'pending verification') !== false) {
                    continue;
                }

                $itemKey = strtolower((string) ($item['name'] ?? ''));
                $allowedForItem = $allowedPrices[$itemKey] ?? ($allowedPrices['_general'] ?? []);
                $normalizedPrice = $this->normalizer->normalize('price', $rawPrice);

                if (! in_array($normalizedPrice, $allowedForItem, true)) {
                    $reasons[] = "Section \"{$label}\" contains an unverified price (\"{$rawPrice}\").";
                }
            }
        }

        // Scan free-text fields (including manual edits) so manual edits cannot bypass verification rules.
        $combinedText = trim(implode("\n", array_filter([
            $section->heading,
            $section->subheading,
            $section->body_content,
        ])));

        if ($combinedText === '') {
            return;
        }

        $this->validateFreeTextClaims($combinedText, $label, $context, $reasons);
        $this->validateAgainstRejectedAndUnverifiedFacts(
            $combinedText,
            $data,
            $label,
            $context,
            $rejectedFacts,
            $unverifiedAiFacts,
            $verifiedMaskValues,
            $reasons,
        );
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  list<string>  $reasons
     */
    private function validateFreeTextClaims(string $text, string $label, array $context, array &$reasons): void
    {
        if (preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $emailMatches)) {
            foreach ($emailMatches[0] as $email) {
                if (! $this->matchesAllowed('email', $email, $context['allowed_emails'] ?? [])) {
                    $reasons[] = "Section \"{$label}\" text contains an unverified email ({$email}).";
                }
            }
        }

        if (preg_match_all('/(?:\+?\d[\d\s().\-]{6,}\d)/', $text, $phoneMatches)) {
            foreach ($phoneMatches[0] as $phoneCandidate) {
                $digits = preg_replace('/\D+/', '', $phoneCandidate) ?? '';
                if (strlen($digits) >= 7 && ! $this->matchesAllowed('phone', $phoneCandidate, $context['allowed_phones'] ?? [])) {
                    $reasons[] = "Section \"{$label}\" text contains an unverified phone number ({$phoneCandidate}).";
                }
            }
        }

        if (preg_match_all('/(?:\$\s*\d+(?:[.,]\d{1,2})?|\b(?:USD|EUR|GBP|INR)\s*\d+(?:[.,]\d{1,2})?)/i', $text, $priceMatches)) {
            $allAllowedPrices = collect($context['allowed_prices'] ?? [])->flatten()->unique()->all();
            foreach ($priceMatches[0] as $priceCandidate) {
                $normalized = $this->normalizer->normalize('price', $priceCandidate);
                if (! in_array($normalized, $allAllowedPrices, true)) {
                    $reasons[] = "Section \"{$label}\" text contains an unverified price ({$priceCandidate}).";
                }
            }
        }

        if (preg_match('/\b(award[- ]winning|certified by|accredited by|#1 rated|5[- ]star review|customer testimonial|founded in \d{4}|established in \d{4})\b/i', $text) === 1) {
            $reasons[] = "Section \"{$label}\" contains unsupported promotional claims (awards, certifications, testimonials, or founding date).";
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $context
     * @param  Collection<int, BusinessFact>  $rejectedFacts
     * @param  Collection<int, BusinessFact>  $unverifiedAiFacts
     * @param  list<string>  $verifiedMaskValues
     * @param  list<string>  $reasons
     */
    private function validateAgainstRejectedAndUnverifiedFacts(
        string $combinedText,
        array $data,
        string $label,
        array $context,
        $rejectedFacts,
        $unverifiedAiFacts,
        array $verifiedMaskValues,
        array &$reasons,
    ): void {
        $searchable = strtolower($combinedText.' '.json_encode($data, JSON_UNESCAPED_SLASHES));
        $maskedForRejected = $verifiedMaskValues !== []
            ? str_replace($verifiedMaskValues, ' ', $searchable)
            : $searchable;

        foreach ($rejectedFacts as $rejected) {
            $needle = strtolower(trim((string) $rejected->extracted_value));
            if (strlen($needle) >= 4 && str_contains($maskedForRejected, $needle)) {
                $reasons[] = "Section \"{$label}\" references a rejected {$rejected->fieldLabel()} value.";
            }
        }

        foreach ($unverifiedAiFacts as $aiFact) {
            $needle = strtolower(trim((string) $aiFact->extracted_value));
            if (strlen($needle) < 4 || ! str_contains($searchable, $needle)) {
                continue;
            }

            if ($this->isFactAllowedInContext($aiFact, $context)) {
                continue;
            }

            $reasons[] = "Section \"{$label}\" uses an unverified AI-extracted {$aiFact->fieldLabel()} value. Confirm it in Verification Dashboard before publishing.";
        }
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function isFactAllowedInContext(BusinessFact $fact, array $context): bool
    {
        return match ($fact->field_name) {
            'phone' => $this->matchesAllowed('phone', $fact->extracted_value, $context['allowed_phones'] ?? []),
            'email' => $this->matchesAllowed('email', $fact->extracted_value, $context['allowed_emails'] ?? []),
            'address' => $this->matchesAllowed('address', $fact->extracted_value, $context['allowed_addresses'] ?? []),
            'business_hours' => $this->matchesAllowed('business_hours', $fact->extracted_value, $context['allowed_hours'] ?? []),
            'website' => $this->matchesAllowed('website', $fact->extracted_value, $context['allowed_websites'] ?? []),
            'social_link' => $this->matchesAllowed('social_link', $fact->extracted_value, $context['allowed_social_links'] ?? []),
            'price' => in_array(
                $this->normalizer->normalize('price', $fact->extracted_value),
                collect($context['allowed_prices'] ?? [])->flatten()->all(),
                true,
            ),
            default => false,
        };
    }

    /**
     * @param  list<string>  $allowedNormalized
     */
    private function matchesAllowed(string $fieldName, string $candidate, array $allowedNormalized): bool
    {
        if ($allowedNormalized === []) {
            return false;
        }

        $normalized = $this->normalizer->normalize($fieldName, $candidate);

        return in_array($normalized, $allowedNormalized, true);
    }

    /**
     * Collect exact active verified values (owner_confirmed / source_supported facts and non-rejected
     * verified business profile fields), sorted longest-first, so substring overlap inside verified
     * strings does not trigger false positives against rejected shorter variants.
     *
     * @param  Collection<int, BusinessFact>  $allFacts
     * @param  Collection<int, BusinessFact>  $rejectedFacts
     * @param  array<string, mixed>  $context
     * @return list<string>
     */
    private function collectVerifiedMaskValues($allFacts, $rejectedFacts, array $context): array
    {
        $rejectedSet = $rejectedFacts
            ->map(fn (BusinessFact $fact): string => strtolower(trim((string) $fact->extracted_value)))
            ->filter(fn (string $val): bool => $val !== '')
            ->values()
            ->all();

        $values = [];

        foreach ($allFacts as $fact) {
            if (! in_array($fact->verification_status, [BusinessFact::STATUS_OWNER_CONFIRMED, BusinessFact::STATUS_SOURCE_SUPPORTED], true)) {
                continue;
            }

            $val = strtolower(trim((string) $fact->extracted_value));
            if (strlen($val) >= 4) {
                $values[] = $val;
            }
        }

        $profile = is_array($context['business'] ?? null) ? $context['business'] : [];
        foreach (['name', 'category', 'city', 'state', 'country', 'address', 'website_url'] as $field) {
            $raw = $profile[$field] ?? null;
            if (! is_string($raw)) {
                continue;
            }

            $val = strtolower(trim($raw));
            if (strlen($val) >= 4 && ! in_array($val, $rejectedSet, true)) {
                $values[] = $val;
            }
        }

        $unique = array_values(array_unique($values));
        usort($unique, fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return $unique;
    }
}
