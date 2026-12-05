<?php

namespace App\Modules\Publishing\Actions;

use App\Modules\Website\Models\Website;
use Illuminate\Support\Facades\DB;

class UnpublishWebsite
{
    /**
     * Take a website offline immediately while preserving its draft, slug, and sections.
     */
    public function execute(Website $website): Website
    {
        return DB::transaction(function () use ($website): Website {
            $lockedWebsite = Website::query()->lockForUpdate()->findOrFail($website->id);
            $lockedWebsite->status = Website::STATUS_UNPUBLISHED;
            $lockedWebsite->last_unpublished_at = now();
            $lockedWebsite->save();

            return $lockedWebsite->fresh();
        });
    }
}
