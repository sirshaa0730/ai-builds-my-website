<?php

namespace App\Modules\Website\Services;

use App\Modules\Business\Models\Business;
use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Verification\Models\BusinessFact;
use App\Modules\Verification\Services\FactNormalizer;

class VerifiedWebsiteContextBuilder
{
    public function __construct(
        private readonly FactNormalizer $normalizer,
    ) {}

    /**
     * Build a strictly verified context payload for AI website generation and post-AI guardrails.
     *
     * Only owner-confirmed and multi-source supported facts (plus non-conflicting onboarding profile
     * fields) are eligible. Unverified single-source AI facts, conflicting facts, and rejected facts
     * are explicitly excluded from factual claims.
     *
     * @return array{
     *     business: array<string, mixed>,
     *     verified_facts: list<array<string, mixed>>,
     *     conflicted_fields: list<string>,
     *     missing_fields: list<string>,
     *     gallery_images: list<array{source_id: int, url: string, alt: string}>,
     *     allowed_phones: list<string>,
     *     allowed_emails: list<string>,
     *     allowed_addresses: list<string>,
     *     allowed_hours: list<string>,
     *     allowed_websites: list<string>,
     *     allowed_social_links: list<string>,
     *     allowed_prices: array<string, list<string>>
     * }
     */
    public function build(Business $business): array
    {
        $allFacts = $business->facts()->get();

        $conflictedFields = $allFacts
            ->where('verification_status', BusinessFact::STATUS_CONFLICTING)
            ->pluck('field_name')
            ->unique()
            ->values()
            ->all();

        // Only owner_confirmed or source_supported facts are eligible for factual claims.
        $eligibleFacts = $allFacts->filter(
            fn (BusinessFact $fact): bool => in_array($fact->verification_status, [
                BusinessFact::STATUS_OWNER_CONFIRMED,
                BusinessFact::STATUS_SOURCE_SUPPORTED,
            ], true) && ! in_array($fact->field_name, $conflictedFields, true),
        );

        $verifiedFactsList = $eligibleFacts->map(fn (BusinessFact $fact): array => [
            'field_name' => $fact->field_name,
            'item_key' => $fact->item_key,
            'value' => $fact->extracted_value,
            'verification_status' => $fact->verification_status,
        ])->values()->all();

        $allowedPhones = [];
        $allowedEmails = [];
        $allowedAddresses = [];
        $allowedHours = [];
        $allowedWebsites = [];
        $allowedSocialLinks = [];
        $allowedPrices = [];

        // Owner-provided onboarding profile values are eligible unless the field has an active conflict.
        if (filled($business->phone) && ! in_array('phone', $conflictedFields, true)) {
            $allowedPhones[] = $this->normalizer->normalize('phone', (string) $business->phone);
        }

        if (filled($business->email) && ! in_array('email', $conflictedFields, true)) {
            $allowedEmails[] = $this->normalizer->normalize('email', (string) $business->email);
        }

        if (filled($business->address) && ! in_array('address', $conflictedFields, true)) {
            $allowedAddresses[] = $this->normalizer->normalize('address', (string) $business->address);
        }

        if (filled($business->website_url) && ! in_array('website', $conflictedFields, true)) {
            $allowedWebsites[] = $this->normalizer->normalize('website', (string) $business->website_url);
        }

        foreach ($eligibleFacts as $fact) {
            $normalized = $this->normalizer->normalize($fact->field_name, $fact->extracted_value);

            match ($fact->field_name) {
                'phone' => $allowedPhones[] = $normalized,
                'email' => $allowedEmails[] = $normalized,
                'address' => $allowedAddresses[] = $normalized,
                'business_hours' => $allowedHours[] = $normalized,
                'website' => $allowedWebsites[] = $normalized,
                'social_link' => $allowedSocialLinks[] = $normalized,
                'price' => $allowedPrices[$fact->item_key ?? '_general'][] = $normalized,
                default => null,
            };
        }

        $galleryImages = $business->sources()
            ->whereIn('source_type', [BusinessSource::TYPE_PHOTO, BusinessSource::TYPE_PRICE_LIST])
            ->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/webp'])
            ->whereNotNull('storage_path')
            ->get()
            ->map(fn (BusinessSource $source): array => [
                'source_id' => $source->id,
                'url' => route('businesses.website.media', [$business, $source], false),
                'alt' => $source->original_name ?? "{$business->name} photograph",
            ])
            ->values()
            ->all();

        $missingFields = [];
        if ($allowedPhones === []) {
            $missingFields[] = 'phone';
        }
        if ($allowedEmails === []) {
            $missingFields[] = 'email';
        }
        if ($allowedAddresses === []) {
            $missingFields[] = 'address';
        }
        if ($allowedHours === []) {
            $missingFields[] = 'business_hours';
        }
        if ($allowedPrices === []) {
            $missingFields[] = 'prices';
        }

        return [
            'business' => [
                'id' => $business->id,
                'name' => $business->name,
                'category' => in_array('category', $conflictedFields, true) ? null : $business->category,
                'description' => in_array('description', $conflictedFields, true) ? null : $business->description,
                'city' => $business->city,
                'state' => $business->state,
                'country' => $business->country,
                'phone' => in_array('phone', $conflictedFields, true) ? null : $business->phone,
                'email' => in_array('email', $conflictedFields, true) ? null : $business->email,
                'address' => in_array('address', $conflictedFields, true) ? null : $business->address,
                'website_url' => in_array('website', $conflictedFields, true) ? null : $business->website_url,
            ],
            'verified_facts' => $verifiedFactsList,
            'conflicted_fields' => array_values(array_unique($conflictedFields)),
            'missing_fields' => $missingFields,
            'gallery_images' => $galleryImages,
            'allowed_phones' => array_values(array_unique($allowedPhones)),
            'allowed_emails' => array_values(array_unique($allowedEmails)),
            'allowed_addresses' => array_values(array_unique($allowedAddresses)),
            'allowed_hours' => array_values(array_unique($allowedHours)),
            'allowed_websites' => array_values(array_unique($allowedWebsites)),
            'allowed_social_links' => array_values(array_unique($allowedSocialLinks)),
            'allowed_prices' => $allowedPrices,
        ];
    }
}
