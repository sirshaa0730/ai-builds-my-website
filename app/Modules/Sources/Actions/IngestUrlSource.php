<?php

namespace App\Modules\Sources\Actions;

use App\Modules\Business\Models\Business;
use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Sources\Services\SafeWebsiteFetcher;

class IngestUrlSource
{
    public function __construct(
        private readonly SafeWebsiteFetcher $websiteFetcher,
    ) {}

    public function execute(Business $business, string $sourceType, string $sourceUrl): BusinessSource
    {
        $source = new BusinessSource([
            'source_type' => $sourceType,
            'source_url' => $sourceUrl,
        ]);

        $source->business_id = $business->id;

        if ($sourceType === BusinessSource::TYPE_WEBSITE_URL) {
            $result = $this->websiteFetcher->fetch($sourceUrl);
            $source->extraction_status = $result['status'];
            $source->extracted_text = $result['text'];
            $source->extraction_error = $result['error'];
            $source->processed_at = $result['status'] === BusinessSource::STATUS_PROCESSED ? now() : null;
        } elseif ($sourceType === BusinessSource::TYPE_GOOGLE_BUSINESS_URL) {
            $source->extraction_status = BusinessSource::STATUS_BLOCKED;
            $source->extracted_text = null;
            $source->extraction_error = 'Google Business listing URL saved. Automated retrieval is unavailable, and submitting a URL does not verify business ownership.';
            $source->processed_at = null;
        } else {
            $platformName = $sourceType === BusinessSource::TYPE_INSTAGRAM_URL ? 'Instagram' : 'Facebook';
            $source->extraction_status = BusinessSource::STATUS_BLOCKED;
            $source->extracted_text = null;
            $source->extraction_error = "Automated retrieval from {$platformName} is blocked or requires authentication. The submitted URL was preserved without fabricated content.";
            $source->processed_at = null;
        }

        $source->save();

        return $source;
    }
}
