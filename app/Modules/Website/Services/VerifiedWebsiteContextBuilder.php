<?php

namespace App\Modules\Website\Services;

use App\Modules\Business\Models\Business;
use App\Modules\Verification\Models\BusinessFact;
use App\Modules\Verification\Services\FactNormalizer;
use App\Modules\Website\Models\WebsiteMedia;

class VerifiedWebsiteContextBuilder
{
    public function __construct(
        private readonly FactNormalizer $normalizer,
    ) {}

    /**
     * Build a strictly verified context payload for AI website generation and post-AI guardrails.
     *
     * @return array{
     *     business: array<string, mixed>,
     *     verified_facts: list<array<string, mixed>>,
     *     conflicted_fields: list<string>,
     *     missing_fields: list<string>,
     *     gallery_images: list<array{media_id: int, url: string, alt: string}>,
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
        $verifiedOfferings = [];
        $verifiedCategory = null;
        $verifiedCategoryIsOwner = false;
        $verifiedDescription = null;
        $verifiedDescriptionIsOwner = false;

        if (filled($business->phone) && ! in_array('phone', $conflictedFields, true)) {
            $allowedPhones[] = $this->normalizer->normalize('phone', (string) $business->phone);
        }

        if (filled($business->email) && ! in_array('email', $conflictedFields, true)) {
            $allowedEmails[] = $this->normalizer->normalize('email', (string) $business->email);
        }

        if (filled($business->address) && ! in_array('address', $conflictedFields, true)) {
            $this->registerAllowedAddressVariants((string) $business->address, $business, $allowedAddresses);
        }

        if (filled($business->website_url) && ! in_array('website', $conflictedFields, true)) {
            $allowedWebsites[] = $this->normalizer->normalize('website', (string) $business->website_url);
        }

        foreach ($eligibleFacts as $fact) {
            $normalized = $this->normalizer->normalize($fact->field_name, $fact->extracted_value);
            $isOwner = $fact->verification_status === BusinessFact::STATUS_OWNER_CONFIRMED;

            match ($fact->field_name) {
                'phone' => $allowedPhones[] = $normalized,
                'email' => $allowedEmails[] = $normalized,
                'address' => $this->registerAllowedAddressVariants($fact->extracted_value, $business, $allowedAddresses),
                'business_hours' => $allowedHours[] = $normalized,
                'website' => $allowedWebsites[] = $normalized,
                'social_link' => $allowedSocialLinks[] = $normalized,
                'price' => $allowedPrices[$fact->item_key ?? '_general'][] = $normalized,
                'product_service' => $verifiedOfferings[] = trim((string) $fact->extracted_value),
                'category' => (function () use ($fact, $isOwner, &$verifiedCategory, &$verifiedCategoryIsOwner): void {
                    if ($verifiedCategory === null || ($isOwner && ! $verifiedCategoryIsOwner)) {
                        $verifiedCategory = trim((string) $fact->extracted_value);
                        $verifiedCategoryIsOwner = $isOwner;
                    }
                })(),
                'description' => (function () use ($fact, $isOwner, &$verifiedDescription, &$verifiedDescriptionIsOwner): void {
                    if ($verifiedDescription === null || ($isOwner && ! $verifiedDescriptionIsOwner)) {
                        $verifiedDescription = trim((string) $fact->extracted_value);
                        $verifiedDescriptionIsOwner = $isOwner;
                    }
                })(),
                default => null,
            };
        }

        $effectiveCategory = in_array('category', $conflictedFields, true)
            ? null
            : (filled($business->category) ? trim((string) $business->category) : $verifiedCategory);
        $effectiveDescription = in_array('description', $conflictedFields, true)
            ? null
            : (filled($business->description) ? trim((string) $business->description) : $verifiedDescription);

        // Only owner-approved public website media is eligible for website image slots
        $approvedImages = $business->websiteMedia()
            ->where('is_approved', true)
            ->get()
            ->map(fn (WebsiteMedia $media): array => [
                'media_id' => $media->id,
                'url' => route('businesses.website.approved-media', [$business, $media], false),
                'alt' => $media->alt_text ?? "{$business->name} image",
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
                'category' => $effectiveCategory,
                'description' => $effectiveDescription,
                'city' => $business->city,
                'state' => $business->state,
                'country' => $business->country,
                'phone' => in_array('phone', $conflictedFields, true) ? null : $business->phone,
                'email' => in_array('email', $conflictedFields, true) ? null : $business->email,
                'address' => in_array('address', $conflictedFields, true) ? null : $business->address,
                'website_url' => in_array('website', $conflictedFields, true) ? null : $business->website_url,
            ],
            'verified_facts' => $verifiedFactsList,
            'verified_offerings' => array_values(array_unique(array_filter($verifiedOfferings))),
            'conflicted_fields' => array_values(array_unique($conflictedFields)),
            'missing_fields' => $missingFields,
            'gallery_images' => $approvedImages,
            'allowed_phones' => array_values(array_unique($allowedPhones)),
            'allowed_emails' => array_values(array_unique($allowedEmails)),
            'allowed_addresses' => array_values(array_unique($allowedAddresses)),
            'allowed_hours' => array_values(array_unique($allowedHours)),
            'allowed_websites' => array_values(array_unique($allowedWebsites)),
            'allowed_social_links' => array_values(array_unique($allowedSocialLinks)),
            'allowed_prices' => $allowedPrices,
        ];
    }

    /**
     * Allow verified street address combined with verified city/state/country variants without loosening verification.
     *
     * @param  list<string>  $allowedAddresses
     */
    private function registerAllowedAddressVariants(string $streetAddress, Business $business, array &$allowedAddresses): void
    {
        $base = trim($streetAddress);
        if ($base === '') {
            return;
        }

        $candidates = [$base];

        if (filled($business->city)) {
            $candidates[] = "{$base}, {$business->city}";
            if (filled($business->state)) {
                $candidates[] = "{$base}, {$business->city}, {$business->state}";
                $candidates[] = "{$base}, {$business->city}, {$business->state}, {$business->country}";
            }
            $candidates[] = "{$base}, {$business->city}, {$business->country}";
        }

        foreach ($candidates as $candidate) {
            $allowedAddresses[] = $this->normalizer->normalize('address', $candidate);
        }
    }
}
