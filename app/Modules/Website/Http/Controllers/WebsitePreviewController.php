<?php

namespace App\Modules\Website\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AI\Exceptions\MalformedAiResponseException;
use App\Modules\AI\Exceptions\MissingGeminiConfigurationException;
use App\Modules\Business\Models\Business;
use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Website\Actions\GenerateBusinessWebsite;
use App\Modules\Website\Actions\RegenerateWebsiteSection;
use App\Modules\Website\Actions\UpdateVisualIdentity;
use App\Modules\Website\Actions\UpdateWebsiteSection;
use App\Modules\Website\Http\Requests\GenerateWebsiteRequest;
use App\Modules\Website\Http\Requests\RegenerateSectionRequest;
use App\Modules\Website\Http\Requests\UpdateSectionRequest;
use App\Modules\Website\Http\Requests\UpdateVisualIdentityRequest;
use App\Modules\Website\Models\WebsiteSection;
use App\Modules\Website\Services\NavigationBuilder;
use App\Modules\Website\Services\SectionLayoutRegistry;
use App\Modules\Website\Services\TypographyRegistry;
use App\Modules\Website\Services\VerifiedWebsiteContextBuilder;
use App\Modules\Website\Services\VisualIdentityResolver;
use App\Modules\Website\Services\VisualPaletteRegistry;
use App\Modules\Website\Services\WebsitePayloadValidator;
use App\Modules\Website\Services\WebsiteThemeRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WebsitePreviewController extends Controller
{
    public function preview(
        Request $request,
        Business $business,
        WebsiteThemeRegistry $themeRegistry,
        SectionLayoutRegistry $layoutRegistry,
        NavigationBuilder $navigationBuilder,
        VerifiedWebsiteContextBuilder $contextBuilder,
        WebsitePayloadValidator $payloadValidator,
        VisualIdentityResolver $visualIdentityResolver,
        VisualPaletteRegistry $paletteRegistry,
        TypographyRegistry $typographyRegistry,
    ): View {
        $this->authorizeBusinessAccess($request, $business);

        $website = $business->website()->with('sections')->first();
        $context = $contextBuilder->build($business);
        $effectiveCategory = trim(implode(' ', array_filter([
            (string) ($context['business']['category'] ?? ''),
            (string) ($context['business']['description'] ?? ''),
            implode(' ', is_array($context['verified_offerings'] ?? null) ? $context['verified_offerings'] : []),
        ]))) ?: $business->category;
        $recommendedTheme = $themeRegistry->recommendForCategory($effectiveCategory);
        $activeThemeKey = $website?->theme ?? $recommendedTheme;
        $themeTokens = $themeRegistry->get($activeThemeKey);
        $visualIdentity = $website !== null
            ? $visualIdentityResolver->resolveForWebsite($website)
            : $visualIdentityResolver->resolveRenderData($visualIdentityResolver->recommendForBusiness($business, $activeThemeKey, null, $context));

        $visibleSections = $website
            ? $website->sections->where('is_visible', true)->values()
            : collect();

        $navigation = $website
            ? ($website->navigation_config ?: $navigationBuilder->build($website, $visibleSections))
            : ['brand_label' => $business->name, 'items' => [], 'cta' => null];

        $imageSources = $business->sources()
            ->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/webp'])
            ->orderByDesc('id')
            ->get();

        $approvedMediaList = $business->websiteMedia()
            ->where('is_approved', true)
            ->orderByDesc('id')
            ->get();

        return view('website.preview', [
            'business' => $business,
            'website' => $website,
            'allSections' => $website?->sections ?? collect(),
            'visibleSections' => $visibleSections,
            'themes' => $themeRegistry->all(),
            'activeThemeKey' => $activeThemeKey,
            'recommendedTheme' => $recommendedTheme,
            'themeTokens' => $themeTokens,
            'visualIdentity' => $visualIdentity,
            'palettes' => $paletteRegistry->all(),
            'typographyPresets' => $typographyRegistry->presets(),
            'typographyFonts' => $typographyRegistry->fonts(),
            'bodyFontKeys' => $typographyRegistry->bodyFontKeys(),
            'headingFontKeys' => $typographyRegistry->headingFontKeys(),
            'layoutRegistry' => $layoutRegistry,
            'navigation' => $navigation,
            'imageSources' => $imageSources,
            'approvedMediaBySource' => $approvedMediaList->keyBy('business_source_id'),
            'approvedMediaList' => $approvedMediaList,
            'designBrief' => $website?->design_brief,
            'context' => $context,
            'payloadValidator' => $payloadValidator,
        ]);
    }

    public function generate(
        GenerateWebsiteRequest $request,
        Business $business,
        GenerateBusinessWebsite $generateWebsite,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);

        try {
            $website = $generateWebsite->execute(
                $business,
                $request->validated('theme'),
                $request->validated('design_brief'),
            );
        } catch (MissingGeminiConfigurationException|MalformedAiResponseException $exception) {
            return redirect()
                ->route('businesses.website.preview', $business)
                ->withErrors(['generation' => $exception->getMessage()]);
        }

        return redirect()
            ->route('businesses.website.preview', $business)
            ->with('status', "Draft website \"{$website->title}\" generated with {$website->sections->count()} section(s).");
    }

    public function regenerateSection(
        RegenerateSectionRequest $request,
        Business $business,
        WebsiteSection $section,
        RegenerateWebsiteSection $regenerateSection,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);

        $website = $business->website()->firstOrFail();
        abort_if((int) $section->website_id !== (int) $website->id, 404);

        try {
            $regenerateSection->execute(
                $business,
                $website,
                $section,
                $request->validated('guidance'),
            );
        } catch (MissingGeminiConfigurationException|MalformedAiResponseException $exception) {
            return redirect()
                ->route('businesses.website.preview', $business)
                ->withErrors(['regeneration' => $exception->getMessage()]);
        }

        return redirect()
            ->route('businesses.website.preview', $business)
            ->with('status', "Section \"{$section->typeLabel()}\" regenerated safely.");
    }

    public function updateSection(
        UpdateSectionRequest $request,
        Business $business,
        WebsiteSection $section,
        UpdateWebsiteSection $updateSection,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);

        $website = $business->website()->firstOrFail();
        abort_if((int) $section->website_id !== (int) $website->id, 404);

        $updateSection->execute($section, $request->validated());

        return redirect()
            ->route('businesses.website.preview', $business)
            ->with('status', "Section \"{$section->typeLabel()}\" updated.");
    }

    public function updateVisualIdentity(
        UpdateVisualIdentityRequest $request,
        Business $business,
        UpdateVisualIdentity $updateVisualIdentity,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);

        $website = $business->website()->firstOrFail();
        $result = $updateVisualIdentity->execute($website, $request->validated());

        $message = $website->isPublished()
            ? 'Visual identity saved to your draft. Click Republish Updates when ready to push these styles live.'
            : 'Visual identity updated cleanly in draft preview.';

        $redirect = redirect()
            ->route('businesses.website.preview', $business)
            ->with('status', $message);

        if ($result['contrast_warnings'] !== []) {
            $redirect->with('contrast_warnings', $result['contrast_warnings']);
        }

        return $redirect;
    }

    public function resetVisualIdentity(
        Request $request,
        Business $business,
        UpdateVisualIdentity $updateVisualIdentity,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);

        $website = $business->website()->firstOrFail();
        $updateVisualIdentity->resetToAiRecommendation($website, $business);

        return redirect()
            ->route('businesses.website.preview', $business)
            ->with('status', 'Visual identity reset to the AI-recommended palette and typography.');
    }

    public function media(
        Request $request,
        Business $business,
        BusinessSource $source,
    ): StreamedResponse {
        $this->authorizeBusinessAccess($request, $business);
        abort_if((int) $source->business_id !== (int) $business->id, 404);
        abort_if(blank($source->storage_path) || ! in_array($source->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        $disk = Storage::disk('local');
        abort_if(! $disk->exists($source->storage_path), 404);

        return $disk->response($source->storage_path, null, [
            'Content-Type' => $source->mime_type,
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    private function authorizeBusinessAccess(Request $request, Business $business): void
    {
        if ($business->user_id !== null && (int) $request->user()?->id !== (int) $business->user_id) {
            abort(403, 'You do not have permission to access this draft website.');
        }
    }
}
