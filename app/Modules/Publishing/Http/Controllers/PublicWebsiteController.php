<?php

namespace App\Modules\Publishing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Publishing\Services\PublicSlugService;
use App\Modules\Website\Models\Website;
use App\Modules\Website\Models\WebsiteSection;
use App\Modules\Website\Services\NavigationBuilder;
use App\Modules\Website\Services\SectionLayoutRegistry;
use App\Modules\Website\Services\VisualIdentityResolver;
use App\Modules\Website\Services\WebsitePayloadValidator;
use App\Modules\Website\Services\WebsiteThemeRegistry;
use Illuminate\Http\Response;

class PublicWebsiteController extends Controller
{
    public function show(
        string $slug,
        PublicSlugService $slugService,
        WebsiteThemeRegistry $themeRegistry,
        SectionLayoutRegistry $layoutRegistry,
        NavigationBuilder $navigationBuilder,
        WebsitePayloadValidator $payloadValidator,
        VisualIdentityResolver $visualIdentityResolver,
    ): Response {
        $normalizedSlug = strtolower(trim($slug));

        if (! $slugService->isValidFormat($normalizedSlug) || $slugService->isReserved($normalizedSlug)) {
            return response()->view('public.not-found', [], 404);
        }

        $website = Website::query()
            ->where('slug', $normalizedSlug)
            ->where('status', Website::STATUS_PUBLISHED)
            ->first();

        if ($website === null || ! is_array($website->published_snapshot) || empty($website->published_snapshot['sections'])) {
            return response()->view('public.not-found', [], 404);
        }

        $snapshot = $website->published_snapshot;
        $themeKey = (string) ($snapshot['theme'] ?? $website->theme);
        $themeTokens = $themeRegistry->get($themeKey);

        $snapshotWebsite = new Website;
        $snapshotWebsite->title = (string) ($snapshot['title'] ?? $website->title);
        $snapshotWebsite->slug = $website->slug;
        $snapshotWebsite->theme = $themeKey;
        $snapshotWebsite->status = Website::STATUS_PUBLISHED;
        $snapshotWebsite->navigation_config = is_array($snapshot['navigation'] ?? null) ? $snapshot['navigation'] : null;

        $snapshotSections = collect($snapshot['sections'])
            ->filter(fn ($item): bool => is_array($item) && ($item['is_visible'] ?? true) === true)
            ->sortBy('display_order')
            ->values()
            ->map(function (array $item): WebsiteSection {
                $section = new WebsiteSection;
                $section->section_type = (string) ($item['section_type'] ?? 'about');
                $section->layout_variant = isset($item['layout_variant']) && is_string($item['layout_variant'])
                    ? $item['layout_variant']
                    : null;
                $section->style_config = is_array($item['style_config'] ?? null) ? $item['style_config'] : [];
                $section->heading = $item['heading'] ?? null;
                $section->subheading = $item['subheading'] ?? null;
                $section->body_content = $item['body_content'] ?? null;
                $section->content_data = is_array($item['content_data'] ?? null) ? $item['content_data'] : [];
                $section->display_order = (int) ($item['display_order'] ?? 0);
                $section->is_visible = true;

                return $section;
            });

        $businessMeta = is_array($snapshot['business'] ?? null) ? $snapshot['business'] : [];
        $metaDescription = collect($snapshotSections)
            ->pluck('body_content')
            ->filter()
            ->first() ?? ($businessMeta['name'] ?? $snapshotWebsite->title);

        $navigation = $snapshotWebsite->navigation_config ?: $navigationBuilder->build($snapshotWebsite, $snapshotSections);
        $visualIdentity = $visualIdentityResolver->resolveForWebsite(
            $snapshotWebsite,
            is_array($snapshot['visual_identity'] ?? null) ? $snapshot['visual_identity'] : null,
        );

        return response()->view('public.site', [
            'website' => $snapshotWebsite,
            'visibleSections' => $snapshotSections,
            'themeTokens' => $themeTokens,
            'visualIdentity' => $visualIdentity,
            'layoutRegistry' => $layoutRegistry,
            'navigation' => $navigation,
            'payloadValidator' => $payloadValidator,
            'businessMeta' => $businessMeta,
            'metaDescription' => (string) $metaDescription,
        ]);
    }
}
