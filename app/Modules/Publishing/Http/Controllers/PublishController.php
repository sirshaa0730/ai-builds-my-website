<?php

namespace App\Modules\Publishing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Business\Models\Business;
use App\Modules\Publishing\Actions\PublishWebsite;
use App\Modules\Publishing\Actions\UnpublishWebsite;
use App\Modules\Publishing\Exceptions\PublishBlockedException;
use App\Modules\Publishing\Http\Requests\PublishWebsiteRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PublishController extends Controller
{
    public function publish(
        PublishWebsiteRequest $request,
        Business $business,
        PublishWebsite $publishWebsite,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);

        $website = $business->website()->first();
        if ($website === null) {
            return redirect()
                ->route('businesses.website.preview', $business)
                ->withErrors(['publish' => 'Generate a draft website before publishing.']);
        }

        $wasPublished = $website->isPublished();

        try {
            $published = $publishWebsite->execute(
                $business,
                $website,
                $request->validated('slug'),
            );
        } catch (PublishBlockedException $exception) {
            return redirect()
                ->route('businesses.website.preview', $business)
                ->withErrors(['publish' => $exception->getMessage()]);
        }

        $verb = $wasPublished ? 'republished' : 'published';

        return redirect()
            ->route('businesses.website.preview', $business)
            ->with('status', "Website {$verb} (version {$published->published_version}) at ".route('sites.show', $published->slug).'.');
    }

    public function unpublish(
        Request $request,
        Business $business,
        UnpublishWebsite $unpublishWebsite,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);

        $website = $business->website()->first();
        if ($website === null) {
            return redirect()
                ->route('businesses.website.preview', $business)
                ->withErrors(['publish' => 'No website exists to unpublish.']);
        }

        $unpublishWebsite->execute($website);

        return redirect()
            ->route('businesses.website.preview', $business)
            ->with('status', 'Website unpublished. Its public URL is no longer accessible, and your draft sections remain preserved.');
    }

    private function authorizeBusinessAccess(Request $request, Business $business): void
    {
        if ($business->user_id !== null && (int) $request->user()?->id !== (int) $business->user_id) {
            abort(403, 'You do not have permission to publish or manage this website.');
        }
    }
}
