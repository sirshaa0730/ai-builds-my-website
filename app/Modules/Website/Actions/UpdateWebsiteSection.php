<?php

namespace App\Modules\Website\Actions;

use App\Modules\Website\Models\WebsiteMedia;
use App\Modules\Website\Models\WebsiteSection;
use App\Modules\Website\Services\NavigationBuilder;
use App\Modules\Website\Services\SectionLayoutRegistry;
use App\Modules\Website\Services\VerifiedWebsiteContextBuilder;
use App\Modules\Website\Services\WebsitePayloadValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateWebsiteSection
{
    public function __construct(
        private readonly SectionLayoutRegistry $layoutRegistry,
        private readonly WebsitePayloadValidator $payloadValidator,
        private readonly VerifiedWebsiteContextBuilder $contextBuilder,
        private readonly NavigationBuilder $navigationBuilder,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function execute(WebsiteSection $section, array $validated): WebsiteSection
    {
        return DB::transaction(function () use ($section, $validated): WebsiteSection {
            $section->loadMissing('website.business');
            $website = $section->website;
            $business = $website->business;

            if (array_key_exists('heading', $validated)) {
                $section->heading = $validated['heading'];
            }

            if (array_key_exists('subheading', $validated)) {
                $section->subheading = $validated['subheading'];
            }

            if (array_key_exists('body_content', $validated)) {
                $section->body_content = $validated['body_content'];
            }

            if (array_key_exists('is_visible', $validated)) {
                $section->is_visible = (bool) $validated['is_visible'];
            }

            if (array_key_exists('display_order', $validated)) {
                $section->display_order = (int) $validated['display_order'];
            }

            if (array_key_exists('layout_variant', $validated) && filled($validated['layout_variant'])) {
                $candidateVariant = (string) $validated['layout_variant'];
                if (! $this->layoutRegistry->isValidVariant($section->section_type, $candidateVariant)) {
                    throw ValidationException::withMessages([
                        'layout_variant' => "Layout variant '{$candidateVariant}' is not allowed for {$section->section_type}.",
                    ]);
                }

                $section->layout_variant = $candidateVariant;
            }

            if (array_key_exists('style_config', $validated)) {
                $merged = array_merge(
                    is_array($section->style_config) ? $section->style_config : [],
                    $this->layoutRegistry->sanitizeStyleConfig($validated['style_config']),
                );
                $section->style_config = $merged;
            }

            $contentData = is_array($section->content_data) ? $section->content_data : [];

            if (array_key_exists('cta_label', $validated)) {
                $label = trim(strip_tags((string) ($validated['cta_label'] ?? '')));
                if ($label === '') {
                    unset($contentData['cta_label'], $contentData['cta_text']);
                } else {
                    $contentData['cta_label'] = mb_substr($label, 0, 80);
                    unset($contentData['cta_text']);
                }
            }

            if (array_key_exists('cta_url', $validated)) {
                $rawUrl = trim((string) ($validated['cta_url'] ?? ''));
                if ($rawUrl === '') {
                    unset($contentData['cta_url'], $contentData['cta_link']);
                } else {
                    $context = $this->contextBuilder->build($business);
                    $safeUrl = $this->payloadValidator->sanitizeCtaUrl($rawUrl, $context);
                    if ($safeUrl === null) {
                        throw ValidationException::withMessages([
                            'cta_url' => 'Enter a valid internal section anchor (#section-...), verified URL, verified email, or verified phone link.',
                        ]);
                    }
                    $contentData['cta_url'] = $safeUrl;
                    unset($contentData['cta_link']);
                }
            }

            if (array_key_exists('image_media_id', $validated)) {
                if ($validated['image_media_id'] === null || $validated['image_media_id'] === '') {
                    unset($contentData['image']);
                } else {
                    $media = WebsiteMedia::query()
                        ->whereKey((int) $validated['image_media_id'])
                        ->where('business_id', $business->id)
                        ->where('is_approved', true)
                        ->first();

                    if ($media === null) {
                        throw ValidationException::withMessages([
                            'image_media_id' => 'Selected image is not approved public media for this business.',
                        ]);
                    }

                    $contentData['image'] = route('businesses.website.approved-media', [$business, $media], false);
                }
            }

            $section->content_data = $contentData;
            $section->generation_status = WebsiteSection::GEN_STATUS_MANUALLY_EDITED;
            $section->is_manually_edited = true;
            $section->save();

            $visibleSections = $website->sections()->where('is_visible', true)->orderBy('display_order')->get();
            $website->navigation_config = $this->navigationBuilder->build($website, $visibleSections);
            $website->save();

            return $section->fresh();
        });
    }
}
