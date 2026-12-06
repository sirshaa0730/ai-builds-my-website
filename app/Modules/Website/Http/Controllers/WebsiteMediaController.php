<?php

namespace App\Modules\Website\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Business\Models\Business;
use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Website\Models\WebsiteMedia;
use App\Modules\Website\Services\WebsiteMediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WebsiteMediaController extends Controller
{
    public function approve(
        Request $request,
        Business $business,
        BusinessSource $source,
        WebsiteMediaService $mediaService,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);
        abort_if((int) $source->business_id !== (int) $business->id, 404);

        $validated = $request->validate([
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $mediaService->approveSource($business, $source, $validated['alt_text'] ?? null);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('businesses.website.preview', $business)
                ->withErrors(['media' => $exception->getMessage()]);
        }

        return redirect()
            ->route('businesses.website.preview', $business)
            ->with('status', 'Image approved for public website media.');
    }

    public function revoke(
        Request $request,
        Business $business,
        WebsiteMedia $media,
        WebsiteMediaService $mediaService,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);
        abort_if((int) $media->business_id !== (int) $business->id, 404);

        $approvedUrl = route('businesses.website.approved-media', [$business, $media], false);

        $mediaService->revoke($media);

        $website = $business->website()->with('sections')->first();
        if ($website !== null) {
            foreach ($website->sections as $section) {
                $contentData = is_array($section->content_data) ? $section->content_data : [];
                $changed = false;

                if (($contentData['image'] ?? null) === $approvedUrl) {
                    unset($contentData['image']);
                    $changed = true;
                }

                if (isset($contentData['images']) && is_array($contentData['images'])) {
                    $filtered = array_values(array_filter(
                        $contentData['images'],
                        fn ($item): bool => $item !== $approvedUrl,
                    ));
                    if (count($filtered) !== count($contentData['images'])) {
                        $contentData['images'] = $filtered;
                        $changed = true;
                    }
                }

                if ($changed) {
                    $section->content_data = $contentData;
                    $section->save();
                }
            }
        }

        return redirect()
            ->route('businesses.website.preview', $business)
            ->with('status', 'Public media approval revoked. The private source file remains intact.');
    }

    public function showApproved(
        Request $request,
        Business $business,
        WebsiteMedia $media,
    ): StreamedResponse {
        $this->authorizeBusinessAccess($request, $business);
        abort_if((int) $media->business_id !== (int) $business->id || ! $media->is_approved, 404);

        $disk = Storage::disk('public');
        abort_if(! $disk->exists($media->public_path), 404);

        return $disk->response($media->public_path, null, [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    private function authorizeBusinessAccess(Request $request, Business $business): void
    {
        if ($business->user_id !== null && (int) $request->user()?->id !== (int) $business->user_id) {
            abort(403, 'You do not have permission to manage media for this business.');
        }
    }
}
