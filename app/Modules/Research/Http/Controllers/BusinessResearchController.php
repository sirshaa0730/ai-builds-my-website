<?php

namespace App\Modules\Research\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Business\Models\Business;
use App\Modules\Research\Actions\DiscoverBusinessSources;
use App\Modules\Research\Actions\ResolveDiscoveredSourceIdentity;
use App\Modules\Research\Http\Requests\ResolveSourceIdentityRequest;
use App\Modules\Research\Http\Requests\StartResearchRequest;
use App\Modules\Sources\Models\BusinessSource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BusinessResearchController extends Controller
{
    public function run(
        StartResearchRequest $request,
        Business $business,
        DiscoverBusinessSources $discoverSources,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);

        $run = $discoverSources->execute(
            $business,
            $request->validated('focus_query'),
            $request->user()?->id,
        );

        $redirect = redirect()->route('businesses.sources.index', $business);

        if ($run->error_message !== null) {
            return $redirect
                ->with('status', "Web discovery saved {$run->discovered_count} source(s) ({$run->ambiguous_count} need identity confirmation).")
                ->withErrors(['research' => $run->error_message]);
        }

        return $redirect->with(
            'status',
            "Web research completed: {$run->discovered_count} source(s) discovered, {$run->fetched_count} page(s) extracted, {$run->ambiguous_count} ambiguous result(s) flagged, and {$run->facts_extracted_count} candidate fact evidence item(s) sent for verification.",
        );
    }

    public function resolveIdentity(
        ResolveSourceIdentityRequest $request,
        Business $business,
        BusinessSource $source,
        ResolveDiscoveredSourceIdentity $resolveIdentity,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);
        abort_if((int) $source->business_id !== (int) $business->id, 404);

        $decision = (string) $request->validated('decision');
        $updated = $resolveIdentity->execute($source, $decision, $request->user()?->id);

        $label = $updated->page_title ?: $updated->source_url ?: $updated->typeLabel();

        if ($decision === 'confirm') {
            return redirect()
                ->back()
                ->with('status', "Confirmed \"{$label}\" as belonging to {$business->name}. Discovered facts remain unverified until reviewed in Verification.");
        }

        return redirect()
            ->back()
            ->with('status', "Marked \"{$label}\" as not belonging to {$business->name} and excluded its unconfirmed claims.");
    }

    private function authorizeBusinessAccess(Request $request, Business $business): void
    {
        if ($business->user_id !== null && (int) $request->user()?->id !== (int) $business->user_id) {
            abort(403, 'You do not have permission to run research for this business.');
        }
    }
}
