<?php

namespace App\Modules\Website\Services;

use App\Modules\AI\Exceptions\MalformedAiResponseException;
use App\Modules\Verification\Services\FactNormalizer;
use App\Modules\Website\Models\WebsiteSection;
use Illuminate\Support\Str;

class WebsitePayloadValidator
{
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
        private readonly SectionLayoutRegistry $layoutRegistry,
    ) {}

    /**
     * @param  array<string, mixed>  $context
     * @return array{
     *     title: string,
     *     theme: string,
     *     sections: list<array{
     *         section_type: string,
     *         layout_variant: string,
     *         style_config: array<string, mixed>,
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

            $validatedSection = $this->validateSectionPayload($rawSection, $sectionType, $context, (int) $index + 1);

            if ($this->isEmptyUnsupportedSectionShell($validatedSection)) {
                continue;
            }

            $sections[] = $validatedSection;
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
     * @param  array<string, mixed>  $context
     * @return array{
     *     section_type: string,
     *     layout_variant: string,
     *     style_config: array<string, mixed>,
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

        $layoutVariant = $this->layoutRegistry->resolveVariant(
            $expectedSectionType,
            $rawSection['layout_variant'] ?? null,
        );

        $styleConfig = $this->layoutRegistry->sanitizeStyleConfig($rawSection['style_config'] ?? null);

        $heading = $this->sanitizePlainText($rawSection['heading'] ?? null, 255);
        $subheading = $this->sanitizePlainText($rawSection['subheading'] ?? null, 500);
        $bodyContent = $this->sanitizePlainText($rawSection['body_content'] ?? null, 4000);

        $rawContentData = is_array($rawSection['content_data'] ?? null) ? $rawSection['content_data'] : [];
        $contentData = $this->enforceFactualGuardrails($rawContentData, $expectedSectionType, $context);

        return [
            'section_type' => $expectedSectionType,
            'layout_variant' => $layoutVariant,
            'style_config' => $styleConfig,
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

        if (preg_match('#^/businesses/\d+/website/(?:approved-)?media/\d+$#', $trimmed) === 1) {
            return true;
        }

        if (preg_match('#^/sites/[a-z0-9\-]+/media/\d+$#', $trimmed) === 1) {
            return true;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        return in_array($scheme, ['http', 'https'], true) && filled($parts['host'] ?? null);
    }

    public function isSafeHttpUrl(mixed $url): bool
    {
        if (! is_string($url) || trim($url) === '') {
            return false;
        }

        $parts = parse_url(trim($url));
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        return in_array($scheme, ['http', 'https'], true) && filled($parts['host'] ?? null);
    }

    /**
     * Validate and normalize a CTA URL against safe anchors, verified websites/socials, or verified contact links.
     *
     * @param  array<string, mixed>  $context
     */
    public function sanitizeCtaUrl(mixed $rawUrl, array $context): ?string
    {
        if (! is_string($rawUrl) || trim($rawUrl) === '') {
            return null;
        }

        $trimmed = trim($rawUrl);

        if (preg_match('/^(?:javascript|data|vbscript):/i', $trimmed) === 1) {
            return null;
        }

        // Safe internal section anchor
        if (preg_match('/^#[a-z0-9\-]+$/i', $trimmed) === 1) {
            return strtolower($trimmed);
        }

        // Verified mailto: link
        if (str_starts_with(strtolower($trimmed), 'mailto:')) {
            $email = substr($trimmed, 7);
            if ($this->isAllowedValue('email', $email, $context['allowed_emails'] ?? [])) {
                return 'mailto:'.trim($email);
            }

            return null;
        }

        // Verified tel: link
        if (str_starts_with(strtolower($trimmed), 'tel:')) {
            $phone = substr($trimmed, 4);
            if ($this->isAllowedValue('phone', $phone, $context['allowed_phones'] ?? [])) {
                return 'tel:'.preg_replace('/[^\d+]/', '', $phone);
            }

            return null;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        if ($this->isAllowedValue('website', $trimmed, $context['allowed_websites'] ?? [])
            || $this->isAllowedValue('social_link', $trimmed, $context['allowed_social_links'] ?? [])) {
            return $trimmed;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $rawData
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function enforceFactualGuardrails(array $rawData, string $sectionType, array $context): array
    {
        $sanitized = [];

        // Normalize CTA label/text and url/link (Bug D fix)
        $rawCtaLabel = $rawData['cta_label'] ?? ($rawData['cta_text'] ?? null);
        $cleanCtaLabel = $this->sanitizePlainText($rawCtaLabel, 80);
        $rawCtaUrl = $rawData['cta_url'] ?? ($rawData['cta_link'] ?? null);
        $cleanCtaUrl = $this->sanitizeCtaUrl($rawCtaUrl, $context);

        if ($cleanCtaLabel !== null) {
            $sanitized['cta_label'] = $cleanCtaLabel;
            $sanitized['cta_url'] = $cleanCtaUrl ?? '#section-contact';
        }

        foreach ($rawData as $key => $value) {
            if (! is_string($key) || in_array(strtolower($key), self::FORBIDDEN_FABRICATED_KEYS, true)) {
                continue;
            }

            if (in_array($key, ['cta_label', 'cta_text', 'cta_url', 'cta_link', 'theme'], true)) {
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

            if ($key === 'faqs' && is_array($value)) {
                $sanitized['faqs'] = $this->sanitizeFaqs($value);

                continue;
            }

            if ($key === 'images' && is_array($value)) {
                $sanitized['images'] = $this->sanitizeImages($value, $context);

                continue;
            }

            if ($key === 'image' && is_array($value)) {
                $single = $this->sanitizeImages([$value], $context);
                if ($single !== []) {
                    $sanitized['image'] = $single[0];
                }

                continue;
            }

            if (is_string($value)) {
                $cleanText = $this->sanitizePlainText($value, 1000);
                if ($cleanText !== null) {
                    $sanitized[$key] = $cleanText;
                }
            }
        }

        // Attach approved website media to gallery/portfolio or split hero/about if available and missing
        if (in_array($sectionType, [WebsiteSection::TYPE_GALLERY, WebsiteSection::TYPE_PORTFOLIO], true)
            && empty($sanitized['images'])
            && ! empty($context['gallery_images'])) {
            $sanitized['images'] = $context['gallery_images'];
        }

        if (in_array($sectionType, [WebsiteSection::TYPE_HERO, WebsiteSection::TYPE_ABOUT], true)
            && empty($sanitized['image'])
            && ! empty($context['gallery_images'])) {
            $sanitized['image'] = $context['gallery_images'][0];
        }

        $conflictedFields = $context['conflicted_fields'] ?? [];
        if (in_array($sectionType, [WebsiteSection::TYPE_CONTACT, WebsiteSection::TYPE_LOCATION, WebsiteSection::TYPE_BUSINESS_INFO, WebsiteSection::TYPE_PRICING], true) && $conflictedFields !== []) {
            $sanitized['verification_notice'] = 'Some details are awaiting conflict resolution in Verification Dashboard.';
        }

        return $sanitized;
    }

    /**
     * @param  array<int|string, mixed>  $items
     * @param  array<string, mixed>  $context
     * @return list<array<string, mixed>>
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

            $badge = $this->sanitizePlainText($item['badge'] ?? ($item['step'] ?? null), 60);
            if ($badge !== null) {
                $entry['badge'] = $badge;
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

            if (isset($item['image']) && is_array($item['image'])) {
                $imgs = $this->sanitizeImages([$item['image']], $context);
                if ($imgs !== []) {
                    $entry['image'] = $imgs[0];
                }
            }

            $cleanItems[] = $entry;
        }

        return $cleanItems;
    }

    /**
     * @param  array<int|string, mixed>  $faqs
     * @return list<array{question: string, answer: string}>
     */
    private function sanitizeFaqs(array $faqs): array
    {
        $clean = [];

        foreach ($faqs as $faq) {
            if (! is_array($faq)) {
                continue;
            }

            $question = $this->sanitizePlainText($faq['question'] ?? null, 300);
            $answer = $this->sanitizePlainText($faq['answer'] ?? null, 1000);

            if ($question !== null && $answer !== null) {
                $clean[] = [
                    'question' => $question,
                    'answer' => $answer,
                ];
            }
        }

        return $clean;
    }

    /**
     * @param  array<int|string, mixed>  $images
     * @param  array<string, mixed>  $context
     * @return list<array{url: string, alt: string, media_id?: int}>
     */
    private function sanitizeImages(array $images, array $context): array
    {
        $approvedByUrl = collect($context['gallery_images'] ?? [])->keyBy('url');
        $clean = [];

        foreach ($images as $image) {
            if (! is_array($image)) {
                continue;
            }

            $url = $image['url'] ?? null;
            if (! $this->isSafeImageReference($url)) {
                continue;
            }

            if (str_starts_with((string) $url, '/businesses/') && ! $approvedByUrl->has($url)) {
                continue;
            }

            $entry = [
                'url' => (string) $url,
                'alt' => $this->sanitizePlainText($image['alt'] ?? 'Business image', 200) ?? 'Business image',
            ];

            if ($approvedByUrl->has($url) && isset($approvedByUrl->get($url)['media_id'])) {
                $entry['media_id'] = (int) $approvedByUrl->get($url)['media_id'];
            }

            $clean[] = $entry;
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

        $stripped = strip_tags($value);
        $neutralized = str_replace(['<?php', '<?=', '<?', '?>', '{{', '}}', '{!!', '!!}', '@php', '@endphp'], '', $stripped);
        $collapsed = preg_replace('/\s+/u', ' ', $neutralized) ?? $neutralized;
        $trimmed = trim($collapsed);

        return $trimmed !== '' ? Str::limit($trimmed, $maxLength, '') : null;
    }

    /**
     * Prevent empty gallery, portfolio, or pricing section shells when verified media/items are absent.
     *
     * @param  array<string, mixed>  $section
     */
    private function isEmptyUnsupportedSectionShell(array $section): bool
    {
        $type = (string) ($section['section_type'] ?? '');
        if (! in_array($type, [WebsiteSection::TYPE_GALLERY, WebsiteSection::TYPE_PORTFOLIO, WebsiteSection::TYPE_PRICING], true)) {
            return false;
        }

        $data = is_array($section['content_data'] ?? null) ? $section['content_data'] : [];
        $hasBody = filled($section['body_content'] ?? null);
        $hasImages = ! empty($data['images']) || ! empty($data['image']);
        $hasItems = ! empty($data['items']);

        return ! $hasBody && ! $hasImages && ! $hasItems;
    }
}
