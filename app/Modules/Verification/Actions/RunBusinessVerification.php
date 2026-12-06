<?php

namespace App\Modules\Verification\Actions;

use App\Modules\AI\Services\GeminiFactExtractor;
use App\Modules\Business\Models\Business;
use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Verification\Services\ClarificationEngine;

class RunBusinessVerification
{
    public function __construct(
        private readonly GeminiFactExtractor $extractor,
        private readonly IngestExtractedFacts $ingestExtractedFacts,
        private readonly ClarificationEngine $clarificationEngine,
    ) {}

    /**
     * Extract facts from processed text sources and synchronize conflicts, duplicates, and clarifications.
     *
     * @return array{sources_analyzed: int, facts_ingested: int}
     */
    public function execute(Business $business): array
    {
        $processedSources = $business->sources()
            ->where('extraction_status', BusinessSource::STATUS_PROCESSED)
            ->whereIn('identity_status', [BusinessSource::IDENTITY_CONFIRMED, BusinessSource::IDENTITY_HIGH_MATCH])
            ->whereNotNull('extracted_text')
            ->get();

        $sourcesAnalyzed = 0;
        $factsIngested = 0;

        foreach ($processedSources as $source) {
            $extracted = $this->extractor->extract($source);
            $factsIngested += $this->ingestExtractedFacts->execute($source, $extracted);
            $sourcesAnalyzed++;
        }

        $this->clarificationEngine->syncForBusiness($business);

        return [
            'sources_analyzed' => $sourcesAnalyzed,
            'facts_ingested' => $factsIngested,
        ];
    }
}
