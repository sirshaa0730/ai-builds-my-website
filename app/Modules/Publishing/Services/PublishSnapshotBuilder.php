<?php

namespace App\Modules\Publishing\Services;

use App\Modules\Business\Models\Business;
use App\Modules\Website\Models\Website;
use App\Modules\Website\Models\WebsiteSection;
use App\Modules\Website\Services\WebsitePayloadValidator;
use Illuminate\Support\Str;

class PublishSnapshotBuilder
{
    public function __construct(
        private readonly WebsitePayloadValidator $payloadValidator,
    ) {}

    /**
     * Build a self-contained, privacy-safe public snapshot free of internal IDs, sources, or notes.
     *
     * @return array{
     *     title: string,
     *     theme: string,
     *     business: array{name: string, category: ?string, city: string, state: ?string, country: string},
     *     sections: list<array<string, mixed>>,
     *     content_hash: string
     * }
     */
    public function build(Website $website, Business $business): array
    {
        $visibleSections = $website->sections()
            ->where('is_visible', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $serializedSections = $visibleSections->map(function (WebsiteSection $section): array {
            return [
                'section_type' => $section->section_type,
                'heading' => $this->sanitizeText($section->heading),
                'subheading' => $this->sanitizeText($section->subheading),
                'body_content' => $this->sanitizeText($section->body_content),
                'display_order' => (int) $section->display_order,
                'is_visible' => true,
                'content_data' => $this->sanitizePublicContentData($section->content_data),
            ];
        })->values()->all();

        $corePayload = [
            'title' => (string) $this->sanitizeText($website->title),
            'theme' => (string) $website->theme,
            'business' => [
                'name' => (string) $this->sanitizeText($business->name),
                'category' => $this->sanitizeText($business->category),
                'city' => (string) $this->sanitizeText($business->city),
                'state' => $this->sanitizeText($business->state),
                'country' => (string) $this->sanitizeText($business->country),
            ],
            'sections' => $serializedSections,
        ];

        $corePayload['content_hash'] = hash(
            'sha256',
            json_encode($corePayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '',
        );

        return $corePayload;
    }

    /**
     * @return array<string, mixed>
     */
    private function sanitizePublicContentData(mixed $raw): array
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
                $publicImages = [];
                foreach ($value as $img) {
                    if (! is_array($img)) {
                        continue;
                    }

                    $url = $img['url'] ?? null;
                    // Never expose private /businesses/{id}/website/media/{source} routes publicly
                    if (is_string($url) && str_starts_with($url, '/businesses/')) {
                        continue;
                    }

                    if ($this->payloadValidator->isSafeImageReference($url)) {
                        $publicImages[] = [
                            'url' => (string) $url,
                            'alt' => (string) ($this->sanitizeText($img['alt'] ?? 'Business photo') ?? 'Business photo'),
                        ];
                    }
                }
                if ($publicImages !== []) {
                    $clean['images'] = $publicImages;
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
                    foreach (['name', 'description', 'price'] as $itemKey) {
                        if (isset($item[$itemKey]) && is_string($item[$itemKey])) {
                            $sanitized = $this->sanitizeText($item[$itemKey]);
                            if ($sanitized !== null) {
                                $entry[$itemKey] = $sanitized;
                            }
                        }
                    }

                    if ($entry !== []) {
                        $items[] = $entry;
                    }
                }
                $clean['items'] = $items;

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
