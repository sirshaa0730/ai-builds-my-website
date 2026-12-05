<?php

namespace App\Modules\Website\Actions;

use App\Modules\AI\Services\GeminiWebsiteGenerator;
use App\Modules\Business\Models\Business;
use App\Modules\Website\Models\Website;
use App\Modules\Website\Models\WebsiteSection;
use App\Modules\Website\Services\VerifiedWebsiteContextBuilder;
use App\Modules\Website\Services\WebsiteThemeRegistry;
use Illuminate\Support\Facades\DB;

class GenerateBusinessWebsite
{
    public function __construct(
        private readonly VerifiedWebsiteContextBuilder $contextBuilder,
        private readonly GeminiWebsiteGenerator $generator,
        private readonly WebsiteThemeRegistry $themeRegistry,
    ) {}

    public function execute(Business $business, ?string $selectedTheme = null): Website
    {
        $theme = $selectedTheme && in_array($selectedTheme, $this->themeRegistry->keys(), true)
            ? $selectedTheme
            : $this->themeRegistry->recommendForCategory($business->category);

        $context = $this->contextBuilder->build($business);
        $payload = $this->generator->generateWebsite($business, $context, $theme);

        return DB::transaction(function () use ($business, $payload, $context): Website {
            $website = $business->website()->first() ?? new Website;
            $website->business_id = $business->id;
            $website->title = $payload['title'];
            $website->theme = $payload['theme'];
            $website->template_identifier = 'standard_landing';
            $website->status = Website::STATUS_DRAFT;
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

            return $website->fresh('sections');
        });
    }
}
