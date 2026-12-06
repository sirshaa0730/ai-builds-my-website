<?php

namespace App\Modules\Website\Services;

use App\Modules\Business\Models\Business;
use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Website\Models\WebsiteMedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class WebsiteMediaService
{
    public const int MAX_BYTES = 10 * 1024 * 1024; // 10 MB

    /**
     * @var array<string, string>
     */
    private const array ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Approve a private image BusinessSource for public website display by copying it into public media storage.
     */
    public function approveSource(Business $business, BusinessSource $source, ?string $altText = null): WebsiteMedia
    {
        if ((int) $source->business_id !== (int) $business->id) {
            throw new InvalidArgumentException('Source does not belong to the specified business.');
        }

        $mime = (string) $source->mime_type;
        if (! isset(self::ALLOWED_IMAGE_MIMES[$mime])) {
            throw new InvalidArgumentException('Only JPEG, PNG, and WebP image sources may be approved for public website display. Private PDFs cannot be published.');
        }

        if (blank($source->storage_path) || str_contains((string) $source->storage_path, '..')) {
            throw new InvalidArgumentException('Invalid private source storage path.');
        }

        $privateDisk = Storage::disk('local');
        if (! $privateDisk->exists($source->storage_path)) {
            throw new InvalidArgumentException('Original source image file could not be found.');
        }

        $bytes = $privateDisk->get($source->storage_path);
        if (! is_string($bytes) || $bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Source image size is invalid or exceeds the 10 MB limit.');
        }

        $extension = self::ALLOWED_IMAGE_MIMES[$mime];
        $publicPath = "website-media/{$business->id}/".Str::uuid()->toString().'.'.$extension;
        $publicDisk = Storage::disk('public');

        if (! $publicDisk->put($publicPath, $bytes)) {
            throw new InvalidArgumentException('Unable to copy approved image to public media disk.');
        }

        $cleanAlt = trim(strip_tags((string) ($altText ?: $source->original_name ?: "{$business->name} image")));
        $cleanAlt = $cleanAlt !== '' ? Str::limit($cleanAlt, 255, '') : "{$business->name} image";

        return DB::transaction(function () use ($business, $source, $publicPath, $mime, $bytes, $cleanAlt, $publicDisk): WebsiteMedia {
            $existing = WebsiteMedia::query()
                ->where('business_id', $business->id)
                ->where('business_source_id', $source->id)
                ->first();

            if ($existing !== null && filled($existing->public_path) && $existing->public_path !== $publicPath && $publicDisk->exists($existing->public_path)) {
                $publicDisk->delete($existing->public_path);
            }

            $media = $existing ?? new WebsiteMedia;
            $media->business_id = $business->id;
            $media->business_source_id = $source->id;
            $media->public_path = $publicPath;
            $media->mime_type = $mime;
            $media->file_size = strlen($bytes);
            $media->alt_text = $cleanAlt;
            $media->is_approved = true;
            $media->approved_at = now();
            $media->save();

            return $media;
        });
    }

    /**
     * Revoke public approval and remove the public copy while preserving the original private source file.
     */
    public function revoke(WebsiteMedia $media): void
    {
        DB::transaction(function () use ($media): void {
            $publicDisk = Storage::disk('public');

            if (filled($media->public_path) && ! str_contains($media->public_path, '..') && $publicDisk->exists($media->public_path)) {
                $publicDisk->delete($media->public_path);
            }

            $media->is_approved = false;
            $media->save();
        });
    }
}
