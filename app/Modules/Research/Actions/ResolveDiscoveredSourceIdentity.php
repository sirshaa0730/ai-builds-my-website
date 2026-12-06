<?php

namespace App\Modules\Research\Actions;

use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Sources\Services\SafeWebsiteFetcher;
use App\Modules\Verification\Actions\RunBusinessVerification;
use App\Modules\Verification\Models\BusinessFact;
use App\Modules\Verification\Models\ClarificationQuestion;
use App\Modules\Verification\Services\ClarificationEngine;
use App\Modules\Verification\Services\ConflictDetectionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ResolveDiscoveredSourceIdentity
{
    public function __construct(
        private readonly SafeWebsiteFetcher $websiteFetcher,
        private readonly RunBusinessVerification $runVerification,
        private readonly ConflictDetectionService $conflictDetectionService,
        private readonly ClarificationEngine $clarificationEngine,
    ) {}

    public function execute(BusinessSource $source, string $decision, ?int $userId = null, bool $runExtraction = true): BusinessSource
    {
        $source->loadMissing('business');
        $business = $source->business;

        if ($decision === 'confirm') {
            DB::transaction(function () use ($source, $userId): void {
                $source->identity_status = BusinessSource::IDENTITY_CONFIRMED;

                if ($source->extraction_status === BusinessSource::STATUS_STORED && filled($source->source_url)) {
                    $deferred = $source->provider_metadata['deferred_structured_text'] ?? null;

                    if (is_string($deferred) && $deferred !== '') {
                        $source->extracted_text = $deferred;
                        $source->extraction_status = BusinessSource::STATUS_PROCESSED;
                        $source->processed_at = now();
                    } elseif ($source->source_type === BusinessSource::TYPE_DISCOVERED_WEB_PAGE) {
                        $fetch = $this->websiteFetcher->fetchWithMetadata((string) $source->source_url, false);
                        $source->extraction_status = $fetch['status'];
                        $source->extracted_text = $fetch['text'];
                        $source->extraction_error = $fetch['error'];
                        if (filled($fetch['title'])) {
                            $source->page_title = Str::limit((string) $fetch['title'], 500, '');
                        }
                        $source->processed_at = $fetch['status'] === BusinessSource::STATUS_PROCESSED ? now() : null;
                    }
                }

                $source->save();

                ClarificationQuestion::query()
                    ->where('business_id', $source->business_id)
                    ->where('business_source_id', $source->id)
                    ->where('question_type', ClarificationQuestion::TYPE_IDENTITY_AMBIGUITY)
                    ->where('status', ClarificationQuestion::STATUS_PENDING)
                    ->update([
                        'status' => ClarificationQuestion::STATUS_ANSWERED,
                        'owner_answer' => 'Confirmed by owner as belonging to this business.',
                        'answered_by' => $userId,
                        'answered_at' => now(),
                    ]);
            });

            if ($runExtraction && $source->fresh()?->isEligibleForVerification()) {
                $this->runVerification->execute($business);
            }

            return $source->fresh();
        }

        // Reject source identity
        DB::transaction(function () use ($source, $business, $userId): void {
            $source->identity_status = BusinessSource::IDENTITY_REJECTED;
            $source->save();

            ClarificationQuestion::query()
                ->where('business_id', $business->id)
                ->where('business_source_id', $source->id)
                ->where('question_type', ClarificationQuestion::TYPE_IDENTITY_AMBIGUITY)
                ->where('status', ClarificationQuestion::STATUS_PENDING)
                ->update([
                    'status' => ClarificationQuestion::STATUS_ANSWERED,
                    'owner_answer' => 'Rejected by owner: source belongs to a different entity.',
                    'answered_by' => $userId,
                    'answered_at' => now(),
                ]);

            $affectedFacts = BusinessFact::query()
                ->where('business_id', $business->id)
                ->whereHas('evidences', fn ($q) => $q->where('business_source_id', $source->id))
                ->with(['evidences.source'])
                ->get();

            $groups = [];
            foreach ($affectedFacts as $fact) {
                $hasRemainingEligibleSource = $fact->evidences->contains(function ($ev) use ($source): bool {
                    return (int) $ev->business_source_id !== (int) $source->id
                        && $ev->source !== null
                        && in_array($ev->source->identity_status, [BusinessSource::IDENTITY_CONFIRMED, BusinessSource::IDENTITY_HIGH_MATCH], true);
                });

                if (! $hasRemainingEligibleSource && $fact->verification_status !== BusinessFact::STATUS_OWNER_CONFIRMED) {
                    $fact->verification_status = BusinessFact::STATUS_REJECTED;
                    $fact->owner_resolution_note = 'Source marked as wrong business entity by owner.';
                    $fact->resolved_by = $userId;
                    $fact->resolved_at = now();
                    $fact->save();
                }

                $groups[$fact->field_name.'::'.($fact->item_key ?? '')] = [
                    'field_name' => $fact->field_name,
                    'item_key' => $fact->item_key,
                ];
            }

            foreach ($groups as $group) {
                $this->conflictDetectionService->evaluate($business, $group['field_name'], $group['item_key']);
            }

            $this->clarificationEngine->syncForBusiness($business);
        });

        return $source->fresh();
    }
}
