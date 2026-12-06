<?php

namespace App\Modules\Website\Actions;

use App\Modules\Business\Models\Business;
use App\Modules\Website\Models\Website;
use App\Modules\Website\Services\VerifiedWebsiteContextBuilder;
use App\Modules\Website\Services\VisualIdentityResolver;
use Illuminate\Support\Facades\DB;

class UpdateVisualIdentity
{
    public function __construct(
        private readonly VisualIdentityResolver $resolver,
        private readonly VerifiedWebsiteContextBuilder $contextBuilder,
    ) {}

    /**
     * Persist validated visual identity changes to the draft website without altering published snapshots.
     *
     * @param  array<string, mixed>  $validated
     * @return array{website: Website, contrast_warnings: list<array<string, mixed>>}
     */
    public function execute(Website $website, array $validated): array
    {
        return DB::transaction(function () use ($website, $validated): array {
            $website->loadMissing('business');
            $current = $this->resolver->resolveForWebsite($website)['config'];

            $payload = [
                'palette_key' => $validated['palette_key'] ?? $current['palette_key'],
                'appearance_mode' => $validated['appearance_mode'] ?? $current['appearance_mode'],
                'custom_colors' => ! empty($validated['clear_custom_colors'])
                    ? []
                    : ($validated['custom_colors'] ?? []),
                'typography' => array_merge(
                    is_array($current['typography'] ?? null) ? $current['typography'] : [],
                    is_array($validated['typography'] ?? null) ? $validated['typography'] : [],
                ),
                'recommended_by_ai' => $current['recommended_by_ai'] ?? [],
            ];

            $sanitized = $this->resolver->sanitizeConfig($payload, $current);
            $resolved = $this->resolver->resolveRenderData($sanitized);

            $website->visual_identity = $sanitized;
            $website->save();

            return [
                'website' => $website->fresh(),
                'contrast_warnings' => $resolved['contrast_warnings'],
            ];
        });
    }

    public function resetToAiRecommendation(Website $website, Business $business): Website
    {
        return DB::transaction(function () use ($website, $business): Website {
            $context = $this->contextBuilder->build($business);
            $recommended = $this->resolver->recommendForBusiness(
                $business,
                $website->theme,
                $website->design_brief,
                $context,
            );

            $website->visual_identity = $recommended;
            $website->save();

            return $website->fresh();
        });
    }
}
