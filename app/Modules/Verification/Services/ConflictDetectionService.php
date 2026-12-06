<?php

namespace App\Modules\Verification\Services;

use App\Modules\Business\Models\Business;
use App\Modules\Sources\Models\BusinessSource;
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
            ->with(['evidences.source'])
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

            // Only count eligible confirmed/high-match non-snippet sources toward automatic source_supported corroboration
            $eligibleSources = $fact->evidences
                ->map(fn ($evidence) => $evidence->source)
                ->filter(function ($source): bool {
                    if ($source === null) {
                        return false;
                    }

                    if (! in_array($source->identity_status, [BusinessSource::IDENTITY_CONFIRMED, BusinessSource::IDENTITY_HIGH_MATCH], true)) {
                        return false;
                    }

                    return ! in_array($source->source_type, [BusinessSource::TYPE_DIRECTORY_LISTING, BusinessSource::TYPE_REFERENCE_ARTICLE], true);
                })
                ->unique('id');

            $fact->verification_status = $eligibleSources->count() >= 2
                ? BusinessFact::STATUS_SOURCE_SUPPORTED
                : BusinessFact::STATUS_AI_EXTRACTED;
            $fact->save();
        }

        return false;
    }
}
