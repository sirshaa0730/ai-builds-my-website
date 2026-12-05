<?php

namespace App\Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Business\Actions\CreateBusiness;
use App\Modules\Business\Http\Requests\StoreBusinessRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BusinessController extends Controller
{
    /**
     * Show the business onboarding form.
     */
    public function create(): View
    {
        return view('businesses.create');
    }

    /**
     * Validate and persist a new business profile in draft state.
     */
    public function store(StoreBusinessRequest $request, CreateBusiness $createBusiness): RedirectResponse
    {
        $business = $createBusiness->execute(
            $request->validated(),
            $request->user()?->id,
        );

        return redirect()
            ->route('businesses.create')
            ->with('status', "Business \"{$business->name}\" has been created as a draft.")
            ->with('created_business', [
                'id' => $business->id,
                'name' => $business->name,
                'slug' => $business->slug,
                'status' => $business->status,
                'city' => $business->city,
                'country' => $business->country,
            ]);
    }
}
