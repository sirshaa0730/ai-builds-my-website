<?php

namespace App\Modules\Verification\Services;

use App\Modules\Business\Models\Business;
use App\Modules\Verification\Models\BusinessFact;

class ConflictDetectionService
{
    /**
     * Evaluate conflict and corroboration statuses for a business field (and optional item_key).
     */
    public function evaluate(Business $business, string $fieldName, ?string $itemKey = null): bool
    {
        $facts = BusinessFact::query()
            ->where('business_id', $business->id)
            ->where('field_name', $fieldName)
            ->when(
                $itemKey !== null,
                fn ($query) => $query->where('item_key', $itemKey),
                fn ($query) => $query->whereNull('item_key'),
            )
            ->where('verification_status', '!=', BusinessFact::STATUS_REJECTED)
            ->withCount('evidences')
            ->get();

        if ($facts->isEmpty()) {
            return false;
        }

        $distinctValues = $facts->pluck('normalized_value')->unique()->values();
        $isConflictSensitive = in_array($fieldName, BusinessFact::CONFLICT_SENSITIVE_FIELDS, true);

        if ($isConflictSensitive && $distinctValues->count() > 1) {
            foreach ($facts as $fact) {
                if ($fact->verification_status !== BusinessFact::STATUS_OWNER_CONFIRMED) {
                    $fact->verification_status = BusinessFact::STATUS_CONFLICTING;
                    $fact->save();
                }
            }

            return true;
        }

        foreach ($facts as $fact) {
            if ($fact->verification_status === BusinessFact::STATUS_OWNER_CONFIRMED) {
                continue;
            }

            $fact->verification_status = $fact->evidences_count >= 2
                ? BusinessFact::STATUS_SOURCE_SUPPORTED
                : BusinessFact::STATUS_AI_EXTRACTED;
            $fact->save();
        }

        return false;
    }
}
