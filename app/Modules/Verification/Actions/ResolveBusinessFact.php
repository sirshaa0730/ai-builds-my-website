<?php

namespace App\Modules\Verification\Actions;

use App\Modules\Verification\Models\BusinessFact;
use App\Modules\Verification\Services\ClarificationEngine;
use App\Modules\Verification\Services\ConflictDetectionService;
use Illuminate\Support\Facades\DB;

class ResolveBusinessFact
{
    public function __construct(
        private readonly ConflictDetectionService $conflictDetectionService,
        private readonly ClarificationEngine $clarificationEngine,
    ) {}

    public function confirm(BusinessFact $fact, ?int $userId = null, ?string $note = null): BusinessFact
    {
        return DB::transaction(function () use ($fact, $userId, $note): BusinessFact {
            $fact->verification_status = BusinessFact::STATUS_OWNER_CONFIRMED;
            $fact->owner_resolution_note = filled($note) ? trim((string) $note) : $fact->owner_resolution_note;
            $fact->resolved_by = $userId;
            $fact->resolved_at = now();
            $fact->save();

            $this->conflictDetectionService->evaluate(
                $fact->business,
                $fact->field_name,
                $fact->item_key,
            );

            $this->clarificationEngine->syncForBusiness($fact->business);

            return $fact->fresh();
        });
    }

    public function reject(BusinessFact $fact, ?int $userId = null, ?string $note = null): BusinessFact
    {
        return DB::transaction(function () use ($fact, $userId, $note): BusinessFact {
            $fact->verification_status = BusinessFact::STATUS_REJECTED;
            $fact->owner_resolution_note = filled($note) ? trim((string) $note) : $fact->owner_resolution_note;
            $fact->resolved_by = $userId;
            $fact->resolved_at = now();
            $fact->save();

            $this->conflictDetectionService->evaluate(
                $fact->business,
                $fact->field_name,
                $fact->item_key,
            );

            $this->clarificationEngine->syncForBusiness($fact->business);

            return $fact->fresh();
        });
    }
}
