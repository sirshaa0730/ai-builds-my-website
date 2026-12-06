<?php

namespace App\Modules\Publishing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Publishing\Services\PublicSlugService;
use App\Modules\Website\Models\Website;
use App\Modules\Website\Models\WebsiteMedia;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicMediaController extends Controller
{
    public function show(
        string $slug,
        WebsiteMedia $media,
        PublicSlugService $slugService,
    ): StreamedResponse {
        $normalizedSlug = strtolower(trim($slug));

        if (! $slugService->isValidFormat($normalizedSlug) || $slugService->isReserved($normalizedSlug)) {
            abort(404);
        }

        $website = Website::query()
            ->where('slug', $normalizedSlug)
            ->where('status', Website::STATUS_PUBLISHED)
            ->first();

        if (
            $website === null
            || ! is_array($website->published_snapshot)
            || (int) $media->business_id !== (int) $website->business_id
            || ! $media->is_approved
        ) {
            abort(404);
        }

        $disk = Storage::disk('public');
        abort_if(! $disk->exists($media->public_path), 404);

        return $disk->response($media->public_path, null, [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
