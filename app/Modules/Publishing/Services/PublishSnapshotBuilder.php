<?php

namespace App\Modules\Publishing\Services;

use App\Modules\Business\Models\Business;
use App\Modules\Website\Models\Website;
use App\Modules\Website\Models\WebsiteMedia;
use App\Modules\Website\Models\WebsiteSection;
use App\Modules\Website\Services\NavigationBuilder;
use App\Modules\Website\Services\SectionLayoutRegistry;
use App\Modules\Website\Services\VisualIdentityResolver;
use App\Modules\Website\Services\WebsitePayloadValidator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PublishSnapshotBuilder
{
    public function __construct(
        private readonly WebsitePayloadValidator $payloadValidator,
        private readonly SectionLayoutRegistry $layoutRegistry,
        private readonly NavigationBuilder $navigationBuilder,
        private readonly VisualIdentityResolver $visualIdentityResolver,
    ) {}

    /**
     * Build a self-contained, privacy-safe public snapshot free of internal IDs, private sources, or notes.
     *
     * @return array<string, mixed>
     */
    public function build(Website $website, Business $business, ?string $targetSlug = null): array
    {
        $slug = $targetSlug ?? $website->slug;

        $visibleSections = $website->sections()
            ->where('is_visible', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $approvedMediaMap = WebsiteMedia::query()
            ->where('business_id', $business->id)
            ->where('is_approved', true)
            ->get()
            ->keyBy('id');

        $serializedSections = $visibleSections->map(function (WebsiteSection $section) use ($approvedMediaMap, $slug): array {
            return [
                'section_type' => $section->section_type,
                'layout_variant' => $this->layoutRegistry->resolveVariant($section->section_type, $section->layout_variant),
                'style_config' => $this->layoutRegistry->sanitizeStyleConfig($section->style_config),
                'heading' => $this->sanitizeText($section->heading),
                'subheading' => $this->sanitizeText($section->subheading),
                'body_content' => $this->sanitizeText($section->body_content),
                'display_order' => (int) $section->display_order,
                'is_visible' => true,
                'content_data' => $this->sanitizePublicContentData($section->content_data, $approvedMediaMap, $slug),
            ];
        })->values()->all();

        $navigation = $this->navigationBuilder->build($website, $visibleSections);
        $visualIdentityConfig = $this->visualIdentityResolver->resolveForWebsite($website)['config'];

        $corePayload = [
            'title' => (string) $this->sanitizeText($website->title),
            'theme' => (string) $website->theme,
            'visual_identity' => $visualIdentityConfig,
            'business' => [
                'name' => (string) $this->sanitizeText($business->name),
                'category' => $this->sanitizeText($business->category),
                'city' => (string) $this->sanitizeText($business->city),
                'state' => $this->sanitizeText($business->state),
                'country' => (string) $this->sanitizeText($business->country),
            ],
            'navigation' => $navigation,
            'sections' => $serializedSections,
        ];

        $corePayload['content_hash'] = hash(
            'sha256',
            json_encode($corePayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '',
        );

        return $corePayload;
    }

    /**
     * @param  Collection<int, WebsiteMedia>  $approvedMediaMap
     * @return array<string, mixed>
     */
    private function sanitizePublicContentData(mixed $raw, $approvedMediaMap, string $slug): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $clean = [];

        foreach ($raw as $key => $value) {
            if (! is_string($key) || $key === 'verification_notice') {
                continue;
            }

            if ($key === 'images' && is_array($value)) {
                $publicImages = $this->sanitizePublicImageArray($value, $approvedMediaMap, $slug);
                if ($publicImages !== []) {
                    $clean['images'] = $publicImages;
                }

                continue;
            }

            if ($key === 'image') {
                if (is_string($value)) {
                    $rewritten = $this->rewriteSingleImageUrl($value, $approvedMediaMap, $slug);
                    if ($rewritten !== null) {
                        $clean['image'] = $rewritten;
                    }
                } elseif (is_array($value)) {
                    $publicImages = $this->sanitizePublicImageArray([$value], $approvedMediaMap, $slug);
                    if ($publicImages !== []) {
                        $clean['image'] = $publicImages[0];
                    }
                }

                continue;
            }

            if ($key === 'items' && is_array($value)) {
                $items = [];
                foreach ($value as $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $entry = [];
                    foreach (['name', 'description', 'price', 'badge'] as $itemKey) {
                        if (isset($item[$itemKey]) && is_string($item[$itemKey])) {
                            $sanitized = $this->sanitizeText($item[$itemKey]);
                            if ($sanitized !== null) {
                                $entry[$itemKey] = $sanitized;
                            }
                        }
                    }

                    if (isset($item['image']) && is_array($item['image'])) {
                        $imgs = $this->sanitizePublicImageArray([$item['image']], $approvedMediaMap, $slug);
                        if ($imgs !== []) {
                            $entry['image'] = $imgs[0];
                        }
                    }

                    if ($entry !== []) {
                        $items[] = $entry;
                    }
                }
                $clean['items'] = $items;

                continue;
            }

            if ($key === 'faqs' && is_array($value)) {
                $faqs = [];
                foreach ($value as $faq) {
                    if (! is_array($faq)) {
                        continue;
                    }
                    $q = $this->sanitizeText($faq['question'] ?? null);
                    $a = $this->sanitizeText($faq['answer'] ?? null);
                    if ($q !== null && $a !== null) {
                        $faqs[] = ['question' => $q, 'answer' => $a];
                    }
                }
                if ($faqs !== []) {
                    $clean['faqs'] = $faqs;
                }

                continue;
            }

            if ($key === 'social_links' && is_array($value)) {
                $links = [];
                foreach ($value as $link) {
                    if (is_string($link)) {
                        $sanitized = $this->sanitizeText($link);
                        if ($sanitized !== null) {
                            $links[] = $sanitized;
                        }
                    }
                }
                if ($links !== []) {
                    $clean['social_links'] = $links;
                }

                continue;
            }

            if (is_string($value)) {
                $sanitized = $this->sanitizeText($value);
                if ($sanitized !== null) {
                    $clean[$key] = $sanitized;
                }
            }
        }

        return $clean;
    }

    /**
     * @param  array<int, mixed>  $images
     * @param  Collection<int, WebsiteMedia>  $approvedMediaMap
     * @return list<array{url: string, alt: string}>
     */
    private function sanitizePublicImageArray(array $images, $approvedMediaMap, string $slug): array
    {
        $publicImages = [];

        foreach ($images as $img) {
            $url = is_array($img) ? ($img['url'] ?? null) : (is_string($img) ? $img : null);
            $alt = is_array($img)
                ? (string) ($this->sanitizeText($img['alt'] ?? 'Business photo') ?? 'Business photo')
                : 'Business photo';

            $rewritten = $this->rewriteSingleImageUrl($url, $approvedMediaMap, $slug);
            if ($rewritten !== null) {
                $publicImages[] = is_string($img)
                    ? ['url' => $rewritten, 'alt' => $alt]
                    : ['url' => $rewritten, 'alt' => $alt];
            }
        }

        return $publicImages;
    }

    /**
     * @param  Collection<int, WebsiteMedia>  $approvedMediaMap
     */
    private function rewriteSingleImageUrl(mixed $url, $approvedMediaMap, string $slug): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        if (preg_match('#^/businesses/\d+/website/approved-media/(\d+)$#', $url, $matches) === 1) {
            $mediaId = (int) $matches[1];

            return $approvedMediaMap->has($mediaId)
                ? route('sites.media', [$slug, $mediaId], false)
                : null;
        }

        if (str_starts_with($url, '/businesses/')) {
            return null;
        }

        return $this->payloadValidator->isSafeImageReference($url) ? $url : null;
    }

    private function sanitizeText(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $stripped = strip_tags($value);
        $neutralized = str_replace(['<?php', '<?=', '<?', '?>', '{{', '}}', '{!!', '!!}', '@php', '@endphp'], '', $stripped);
        $trimmed = trim($neutralized);

        return $trimmed !== '' ? Str::limit($trimmed, 4000, '') : null;
    }
}
