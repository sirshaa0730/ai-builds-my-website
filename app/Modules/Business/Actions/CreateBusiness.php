<?php

namespace App\Modules\Business\Actions;

use App\Modules\Business\Models\Business;

class CreateBusiness
{
    /**
     * Persist a new business record in draft state.
     *
     * @param  array<string, mixed>  $validated
     */
    public function execute(array $validated, ?int $userId = null): Business
    {
        $business = new Business($validated);
        $business->user_id = $userId;
        $business->status = Business::STATUS_DRAFT;
        $business->save();

        return $business;
    }
}
