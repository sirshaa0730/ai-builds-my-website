<?php

namespace App\Modules\Website\Actions;

use App\Modules\AI\Services\GeminiWebsiteGenerator;
use App\Modules\Business\Models\Business;
use App\Modules\Website\Models\Website;
use App\Modules\Website\Models\WebsiteSection;
use App\Modules\Website\Services\NavigationBuilder;
use App\Modules\Website\Services\VerifiedWebsiteContextBuilder;
use Illuminate\Support\Facades\DB;

class RegenerateWebsiteSection
{
    public function __construct(
        private readonly VerifiedWebsiteContextBuilder $contextBuilder,
        private readonly GeminiWebsiteGenerator $generator,
        private readonly NavigationBuilder $navigationBuilder,
    ) {}

    public function execute(
        Business $business,
        Website $website,
        WebsiteSection $section,
        ?string $ownerGuidance = null,
    ): WebsiteSection {
        $context = $this->contextBuilder->build($business);
        $payload = $this->generator->generateSection($business, $website, $section, $context, $ownerGuidance);

        return DB::transaction(function () use ($website, $section, $payload): WebsiteSection {
            $section->layout_variant = $payload['layout_variant'] ?? $section->layout_variant;
            $section->style_config = $payload['style_config'] ?? ($section->style_config ?? []);
            $section->heading = $payload['heading'];
            $section->subheading = $payload['subheading'];
            $section->body_content = $payload['body_content'];
            $section->content_data = $payload['content_data'];
            $section->generation_status = WebsiteSection::GEN_STATUS_REGENERATED;
            $section->is_manually_edited = false;
            $section->save();

            $visibleSections = $website->sections()->where('is_visible', true)->orderBy('display_order')->get();
            $website->navigation_config = $this->navigationBuilder->build($website, $visibleSections);
            $website->save();

            return $section->fresh();
        });
    }
}
