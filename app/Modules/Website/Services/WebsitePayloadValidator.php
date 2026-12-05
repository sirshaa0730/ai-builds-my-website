<?php

namespace App\Modules\Website\Services;

use App\Modules\AI\Exceptions\MalformedAiResponseException;
use App\Modules\Verification\Services\FactNormalizer;
use App\Modules\Website\Models\WebsiteSection;
use Illuminate\Support\Str;

class WebsitePayloadValidator
{
    /**
     * Keys representing claims that must never be fabricated by AI.
     *
     * @var list<string>
     */
    private const array FORBIDDEN_FABRICATED_KEYS = [
        'awards',
        'certifications',
        'testimonials',
        'reviews',
        'founded_year',
        'history',
    ];

    public function __construct(
        private readonly FactNormalizer $normalizer,
        private readonly WebsiteThemeRegistry $themeRegistry,
    ) {}

    /**
     * Validate and sanitize an AI-generated full website JSON payload.
     *
     * @param  array<string, mixed>  $context
     * @return array{
     *     title: string,
     *     theme: string,
     *     sections: list<array{
     *         section_type: string,
     *         heading: ?string,
     *         subheading: ?string,
     *         body_content: ?string,
     *         content_data: array<string, mixed>,
     *         display_order: int,
     *         is_visible: bool
     *     }>
     * }
     */
    public function validateWebsitePayload(mixed $decoded, array $context, string $selectedTheme): array
    {
        if (! is_array($decoded) || ! array_key_exists('sections', $decoded) || ! is_array($decoded['sections']) || $decoded['sections'] === []) {
            throw new MalformedAiResponseException('AI website generation response must include a non-empty "sections" array.');
        }

        $fallbackTitle = (string) ($context['business']['name'] ?? 'Business Website');
        $title = $this->sanitizePlainText($decoded['title'] ?? $fallbackTitle, 255) ?: $fallbackTitle;
        $theme = in_array($selectedTheme, $this->themeRegistry->keys(), true)
            ? $selectedTheme
            : WebsiteThemeRegistry::THEME_MODERN_MINIMAL;

        $sections = [];
        foreach ($decoded['sections'] as $index => $rawSection) {
            if (! is_array($rawSection)) {
                throw new MalformedAiResponseException('Each website section returned by AI must be an object.');
            }

            $sectionType = $rawSection['section_type'] ?? null;
            if (! is_string($sectionType) || ! in_array($sectionType, WebsiteSection::ALLOWED_TYPES, true)) {
                continue;
            }

            $sections[] = $this->validateSectionPayload($rawSection, $sectionType, $context, (int) $index + 1);
        }

        if ($sections === []) {
            throw new MalformedAiResponseException('AI website generation response contained no valid website sections.');
        }

        return [
            'title' => $title,
            'theme' => $theme,
            'sections' => $sections,
        ];
    }

    /**
     * Validate and sanitize a single section JSON payload against verified factual guardrails.
     *
     * @param  array<string, mixed>  $context
     * @return array{
     *     section_type: string,
     *     heading: ?string,
     *     subheading: ?string,
     *     body_content: ?string,
     *     content_data: array<string, mixed>,
     *     display_order: int,
     *     is_visible: bool
     * }
     */
    public function validateSectionPayload(
        mixed $rawSection,
        string $expectedSectionType,
        array $context,
        int $defaultOrder = 1,
    ): array {
        if (! is_array($rawSection)) {
            throw new MalformedAiResponseException('AI section regeneration response must be a JSON object.');
        }

        if (isset($rawSection['section_type']) && $rawSection['section_type'] !== $expectedSectionType) {
            throw new MalformedAiResponseException("AI section response mismatched expected type '{$expectedSectionType}'.");
        }

        $heading = $this->sanitizePlainText($rawSection['heading'] ?? null, 255);
        $subheading = $this->sanitizePlainText($rawSection['subheading'] ?? null, 500);
        $bodyContent = $this->sanitizePlainText($rawSection['body_content'] ?? null, 4000);

        $rawContentData = is_array($rawSection['content_data'] ?? null) ? $rawSection['content_data'] : [];
        $contentData = $this->enforceFactualGuardrails($rawContentData, $expectedSectionType, $context);

        return [
            'section_type' => $expectedSectionType,
            'heading' => $heading,
            'subheading' => $subheading,
            'body_content' => $bodyContent,
            'content_data' => $contentData,
            'display_order' => isset($rawSection['display_order']) && is_numeric($rawSection['display_order'])
                ? max(0, (int) $rawSection['display_order'])
                : $defaultOrder,
            'is_visible' => isset($rawSection['is_visible']) ? (bool) $rawSection['is_visible'] : true,
        ];
    }

    public function isSafeImageReference(mixed $url): bool
    {
        if (! is_string($url) || trim($url) === '') {
            return false;
        }

        $trimmed = trim($url);

        if (str_contains($trimmed, '..')) {
            return false;
        }

        if (str_starts_with($trimmed, '/businesses/') && preg_match('#^/businesses/\d+/website/media/\d+$#', $trimmed) === 1) {
            return true;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        return in_array($scheme, ['http', 'https'], true) && filled($parts['host'] ?? null);
    }

    /**
     * Enforce the Golden Rule: strip any unverified or conflicting factual claims from structured data.
     *
     * @param  array<string, mixed>  $rawData
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function enforceFactualGuardrails(array $rawData, string $sectionType, array $context): array
    {
        $sanitized = [];

        foreach ($rawData as $key => $value) {
            if (! is_string($key) || in_array(strtolower($key), self::FORBIDDEN_FABRICATED_KEYS, true)) {
                continue;
            }

            if ($key === 'phone') {
                $cleanPhone = $this->sanitizePlainText($value, 100);
                if ($cleanPhone !== null && $this->isAllowedValue('phone', $cleanPhone, $context['allowed_phones'] ?? [])) {
                    $sanitized['phone'] = $cleanPhone;
                } else {
                    $sanitized['phone_placeholder'] = 'Phone number pending owner verification';
                }

                continue;
            }

            if ($key === 'email') {
                $cleanEmail = $this->sanitizePlainText($value, 255);
                if ($cleanEmail !== null && $this->isAllowedValue('email', $cleanEmail, $context['allowed_emails'] ?? [])) {
                    $sanitized['email'] = $cleanEmail;
                } else {
                    $sanitized['email_placeholder'] = 'Email address pending owner verification';
                }

                continue;
            }

            if ($key === 'address') {
                $cleanAddress = $this->sanitizePlainText($value, 500);
                if ($cleanAddress !== null && $this->isAllowedValue('address', $cleanAddress, $context['allowed_addresses'] ?? [])) {
                    $sanitized['address'] = $cleanAddress;
                } else {
                    $sanitized['address_placeholder'] = 'Street address pending owner confirmation';
                }

                continue;
            }

            if ($key === 'business_hours') {
                $cleanHours = $this->sanitizePlainText($value, 300);
                if ($cleanHours !== null && $this->isAllowedValue('business_hours', $cleanHours, $context['allowed_hours'] ?? [])) {
                    $sanitized['business_hours'] = $cleanHours;
                } else {
                    $sanitized['hours_placeholder'] = 'Opening hours pending owner confirmation';
                }

                continue;
            }

            if ($key === 'website') {
                $cleanWebsite = $this->sanitizePlainText($value, 500);
                if ($cleanWebsite !== null && $this->isAllowedValue('website', $cleanWebsite, $context['allowed_websites'] ?? [])) {
                    $sanitized['website'] = $cleanWebsite;
                }

                continue;
            }

            if ($key === 'social_links' && is_array($value)) {
                $allowedSocials = $context['allowed_social_links'] ?? [];
                $verifiedSocials = [];

                foreach ($value as $socialUrl) {
                    $cleanSocial = $this->sanitizePlainText($socialUrl, 500);
                    if ($cleanSocial !== null && $this->isAllowedValue('social_link', $cleanSocial, $allowedSocials)) {
                        $verifiedSocials[] = $cleanSocial;
                    }
                }

                if ($verifiedSocials !== []) {
                    $sanitized['social_links'] = $verifiedSocials;
                }

                continue;
            }

            if ($key === 'items' && is_array($value)) {
                $sanitized['items'] = $this->sanitizeItems($value, $context);

                continue;
            }

            if ($key === 'images' && is_array($value)) {
                $sanitized['images'] = $this->sanitizeImages($value, $context);

                continue;
            }

            if (is_string($value)) {
                $cleanText = $this->sanitizePlainText($value, 1000);
                if ($cleanText !== null) {
                    $sanitized[$key] = $cleanText;
                }
            }
        }

        // Attach verified gallery photos safely if gallery section requested without images
        if ($sectionType === WebsiteSection::TYPE_GALLERY && empty($sanitized['images']) && ! empty($context['gallery_images'])) {
            $sanitized['images'] = $context['gallery_images'];
        }

        // Surface explicit clarification note when conflicted or missing fields exist on contact/location/pricing
        $conflictedFields = $context['conflicted_fields'] ?? [];
        if (in_array($sectionType, [WebsiteSection::TYPE_CONTACT, WebsiteSection::TYPE_LOCATION, WebsiteSection::TYPE_BUSINESS_INFO, WebsiteSection::TYPE_PRICING], true) && $conflictedFields !== []) {
            $sanitized['verification_notice'] = 'Some details are awaiting conflict resolution in Verification Dashboard.';
        }

        return $sanitized;
    }

    /**
     * @param  array<int|string, mixed>  $items
     * @param  array<string, mixed>  $context
     * @return list<array<string, string>>
     */
    private function sanitizeItems(array $items, array $context): array
    {
        $allowedPrices = $context['allowed_prices'] ?? [];
        $cleanItems = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = $this->sanitizePlainText($item['name'] ?? ($item['title'] ?? null), 200);
            if ($name === null) {
                continue;
            }

            $entry = ['name' => $name];

            $description = $this->sanitizePlainText($item['description'] ?? null, 600);
            if ($description !== null) {
                $entry['description'] = $description;
            }

            $rawPrice = $this->sanitizePlainText($item['price'] ?? null, 100);
            if ($rawPrice !== null) {
                $normalizedPrice = $this->normalizer->normalize('price', $rawPrice);
                $itemKey = strtolower($name);
                $allowedForKey = $allowedPrices[$itemKey] ?? ($allowedPrices['_general'] ?? []);

                if (in_array($normalizedPrice, $allowedForKey, true)) {
                    $entry['price'] = $rawPrice;
                } else {
                    $entry['price'] = 'Price pending verification';
                }
            }

            $cleanItems[] = $entry;
        }

        return $cleanItems;
    }

    /**
     * @param  array<int|string, mixed>  $images
     * @param  array<string, mixed>  $context
     * @return list<array{url: string, alt: string}>
     */
    private function sanitizeImages(array $images, array $context): array
    {
        $validGalleryUrls = collect($context['gallery_images'] ?? [])->pluck('url')->all();
        $clean = [];

        foreach ($images as $image) {
            if (! is_array($image)) {
                continue;
            }

            $url = $image['url'] ?? null;
            if (! $this->isSafeImageReference($url)) {
                continue;
            }

            // Only allow verified gallery media routes or safe external URLs explicitly from context
            if (str_starts_with((string) $url, '/businesses/') && ! in_array($url, $validGalleryUrls, true)) {
                continue;
            }

            $clean[] = [
                'url' => (string) $url,
                'alt' => $this->sanitizePlainText($image['alt'] ?? 'Business photo', 200) ?? 'Business photo',
            ];
        }

        return $clean;
    }

    /**
     * @param  list<string>  $allowedNormalized
     */
    private function isAllowedValue(string $fieldName, string $candidate, array $allowedNormalized): bool
    {
        if ($allowedNormalized === []) {
            return false;
        }

        $normalized = $this->normalizer->normalize($fieldName, $candidate);

        return in_array($normalized, $allowedNormalized, true);
    }

    private function sanitizePlainText(mixed $value, int $maxLength): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        // Strip HTML tags and neutralize any Blade/PHP syntax
        $stripped = strip_tags($value);
        $neutralized = str_replace(['<?php', '<?=', '<?', '?>', '{{', '}}', '{!!', '!!}', '@php', '@endphp'], '', $stripped);
        $collapsed = preg_replace('/\s+/u', ' ', $neutralized) ?? $neutralized;
        $trimmed = trim($collapsed);

        return $trimmed !== '' ? Str::limit($trimmed, $maxLength, '') : null;
    }
}
