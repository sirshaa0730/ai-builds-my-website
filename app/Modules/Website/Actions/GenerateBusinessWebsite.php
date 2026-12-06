<?php

namespace App\Modules\Website\Actions;

use App\Modules\AI\Services\GeminiWebsiteGenerator;
use App\Modules\Business\Models\Business;
use App\Modules\Website\Models\Website;
use App\Modules\Website\Models\WebsiteSection;
use App\Modules\Website\Services\NavigationBuilder;
use App\Modules\Website\Services\VerifiedWebsiteContextBuilder;
use App\Modules\Website\Services\VisualIdentityResolver;
use App\Modules\Website\Services\WebsiteThemeRegistry;
use Illuminate\Support\Facades\DB;

class GenerateBusinessWebsite
{
    public function __construct(
        private readonly VerifiedWebsiteContextBuilder $contextBuilder,
        private readonly GeminiWebsiteGenerator $generator,
        private readonly WebsiteThemeRegistry $themeRegistry,
        private readonly NavigationBuilder $navigationBuilder,
        private readonly VisualIdentityResolver $visualIdentityResolver,
    ) {}

    public function execute(
        Business $business,
        ?string $selectedTheme = null,
        ?string $designBrief = null,
    ): Website {
        $cleanBrief = $this->generator->sanitizeDesignBrief($designBrief);
        $context = $this->contextBuilder->build($business);
        $effectiveCategory = trim(implode(' ', array_filter([
            (string) ($context['business']['category'] ?? ''),
            (string) ($context['business']['description'] ?? ''),
            implode(' ', is_array($context['verified_offerings'] ?? null) ? $context['verified_offerings'] : []),
        ]))) ?: $business->category;

        $theme = $this->themeRegistry->resolveTheme($selectedTheme, $effectiveCategory, $cleanBrief);
        $payload = $this->generator->generateWebsite($business, $context, $theme, $cleanBrief);
        $recommendedIdentity = $this->visualIdentityResolver->recommendForBusiness($business, $theme, $cleanBrief, $context);

        return DB::transaction(function () use ($business, $payload, $context, $cleanBrief, $recommendedIdentity): Website {
            $website = $business->website()->first() ?? new Website;
            $website->business_id = $business->id;
            $website->title = $payload['title'];
            $website->theme = $payload['theme'];
            $website->template_identifier = 'flexible_design_v2';
            $website->design_brief = $cleanBrief;
            if (! is_array($website->visual_identity) || empty($website->visual_identity['palette_key'])) {
                $website->visual_identity = $recommendedIdentity;
            } else {
                // Never override the owner's selected palette/typography; refresh recommendation metadata only
                $existingIdentity = $website->visual_identity;
                $existingIdentity['recommended_by_ai'] = $recommendedIdentity['recommended_by_ai'];
                $website->visual_identity = $existingIdentity;
            }
            if (! $website->exists || blank($website->status)) {
                $website->status = Website::STATUS_DRAFT;
            }
            $website->generation_status = Website::GEN_STATUS_GENERATED;
            $website->generation_error = null;
            $website->generated_content = [
                'missing_fields' => $context['missing_fields'],
                'conflicted_fields' => $context['conflicted_fields'],
                'verified_fact_count' => count($context['verified_facts']),
            ];
            $website->generated_at = now();
            $website->save();

            $website->sections()->delete();

            foreach ($payload['sections'] as $sectionData) {
                $section = new WebsiteSection;
                $section->website_id = $website->id;
                $section->section_type = $sectionData['section_type'];
                $section->layout_variant = $sectionData['layout_variant'] ?? null;
                $section->style_config = $sectionData['style_config'] ?? [];
                $section->heading = $sectionData['heading'];
                $section->subheading = $sectionData['subheading'];
                $section->body_content = $sectionData['body_content'];
                $section->content_data = $sectionData['content_data'];
                $section->display_order = $sectionData['display_order'];
                $section->is_visible = $sectionData['is_visible'];
                $section->generation_status = WebsiteSection::GEN_STATUS_GENERATED;
                $section->is_manually_edited = false;
                $section->save();
            }

            $visibleSections = $website->sections()->where('is_visible', true)->orderBy('display_order')->get();
            $website->navigation_config = $this->navigationBuilder->build($website, $visibleSections);
            $website->save();

            return $website->fresh('sections');
        });
    }
}
