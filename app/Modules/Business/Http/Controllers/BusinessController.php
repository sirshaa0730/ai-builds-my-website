<?php

namespace App\Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Business\Actions\CreateBusiness;
use App\Modules\Business\Http\Requests\StartWebsiteRequest;
use App\Modules\Business\Http\Requests\StoreBusinessRequest;
use App\Modules\Business\Models\Business;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessController extends Controller
{
    /**
     * Display the product welcome experience. Never auto-selects or redirects to existing businesses.
     */
    public function welcome(): View
    {
        return view('home');
    }

    /**
     * List saved business projects with their website generation and publication statuses.
     */
    public function projects(Request $request): View
    {
        $userId = $request->user()?->id;

        $projects = Business::query()
            ->with('website')
            ->when(
                $userId !== null,
                fn ($query) => $query->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $userId)),
                fn ($query) => $query->whereNull('user_id'),
            )
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return view('projects.index', [
            'projects' => $projects,
        ]);
    }

    /**
     * Show the full business onboarding form.
     */
    public function create(): View
    {
        return view('businesses.create');
    }

    /**
     * Quick-start a new business from the welcome form using existing persistence logic
     * and redirect to its source collection onboarding stage.
     */
    public function start(StartWebsiteRequest $request, CreateBusiness $createBusiness): RedirectResponse
    {
        $validated = $request->validated();
        $locationParts = array_values(array_filter(
            array_map('trim', explode(',', (string) $validated['location'])),
            fn (string $part): bool => $part !== '',
        ));

        $city = $locationParts[0] ?? (string) $validated['location'];
        $state = count($locationParts) >= 3 ? $locationParts[1] : null;
        $country = match (true) {
            count($locationParts) >= 3 => implode(', ', array_slice($locationParts, 2)),
            count($locationParts) === 2 => $locationParts[1],
            default => '',
        };

        $business = $createBusiness->execute([
            'name' => (string) $validated['name'],
            'city' => $city,
            'state' => $state,
            'country' => $country,
        ], $request->user()?->id);

        return redirect()
            ->route('businesses.sources.index', $business)
            ->with('status', "Welcome! \"{$business->name}\" has been created. Add your documents, links, or web research below to ground your website in verified facts.");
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
