<?php

namespace App\Modules\Verification\Actions;

use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Verification\Models\BusinessFact;
use App\Modules\Verification\Models\FactEvidence;
use App\Modules\Verification\Services\ConflictDetectionService;
use App\Modules\Verification\Services\FactNormalizer;
use Illuminate\Support\Facades\DB;

class IngestExtractedFacts
{
    public function __construct(
        private readonly FactNormalizer $normalizer,
        private readonly ConflictDetectionService $conflictDetectionService,
    ) {}

    /**
     * Persist validated extracted facts and their source provenance inside a transaction.
     *
     * @param  list<array{
     *     field_name: string,
     *     item_key: ?string,
     *     value: string,
     *     evidence_excerpt: string,
     *     confidence: ?float,
     *     is_uncertain: bool
     * }>  $extractedFacts
     */
    public function execute(BusinessSource $source, array $extractedFacts): int
    {
        if ($extractedFacts === []) {
            return 0;
        }

        return DB::transaction(function () use ($source, $extractedFacts): int {
            $business = $source->business;
            $affectedKeys = [];
            $savedCount = 0;

            foreach ($extractedFacts as $item) {
                $fieldName = $item['field_name'];
                $itemKey = $item['item_key'];
                $normalizedValue = $this->normalizer->normalize($fieldName, $item['value']);

                $fact = BusinessFact::query()
                    ->where('business_id', $business->id)
                    ->where('field_name', $fieldName)
                    ->when(
                        $itemKey !== null,
                        fn ($q) => $q->where('item_key', $itemKey),
                        fn ($q) => $q->whereNull('item_key'),
                    )
                    ->where('normalized_value', $normalizedValue)
                    ->where('verification_status', '!=', BusinessFact::STATUS_REJECTED)
                    ->first();

                if ($fact === null) {
                    $fact = new BusinessFact;
                    $fact->business_id = $business->id;
                    $fact->field_name = $fieldName;
                    $fact->item_key = $itemKey;
                    $fact->extracted_value = $item['value'];
                    $fact->normalized_value = $normalizedValue;
                    $fact->verification_status = BusinessFact::STATUS_AI_EXTRACTED;
                    $fact->confidence_score = $item['confidence'];
                    $fact->extraction_method = BusinessFact::METHOD_GEMINI_AI;
                    $fact->is_uncertain = $item['is_uncertain'];
                    $fact->save();
                }

                $evidence = FactEvidence::query()
                    ->where('business_fact_id', $fact->id)
                    ->where('business_source_id', $source->id)
                    ->first();

                if ($evidence === null) {
                    $evidence = new FactEvidence;
                    $evidence->business_fact_id = $fact->id;
                    $evidence->business_id = $business->id;
                    $evidence->business_source_id = $source->id;
                }

                $evidence->raw_value = $item['value'];
                $evidence->evidence_excerpt = $item['evidence_excerpt'];
                $evidence->extraction_method = BusinessFact::METHOD_GEMINI_AI;
                $evidence->confidence_score = $item['confidence'];
                $evidence->is_uncertain = $item['is_uncertain'];
                $evidence->save();

                $affectedKeys[$fieldName.'::'.($itemKey ?? '')] = [
                    'field_name' => $fieldName,
                    'item_key' => $itemKey,
                ];

                $savedCount++;
            }

            foreach ($affectedKeys as $group) {
                $this->conflictDetectionService->evaluate(
                    $business,
                    $group['field_name'],
                    $group['item_key'],
                );
            }

            return $savedCount;
        });
    }
}
