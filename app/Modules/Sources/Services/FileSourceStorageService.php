<?php

namespace App\Modules\Sources\Services;

use App\Modules\Sources\Models\BusinessSource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class FileSourceStorageService
{
    public const string DISK = 'local';

    public const int MAX_FILE_SIZE_KB = 10240; // 10 MB

    /**
     * Strictly whitelisted MIME types mapped to safe extensions.
     *
     * @var array<string, string>
     */
    private const array ALLOWED_MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Store an uploaded file on the private disk using a generated UUID filename.
     *
     * @return array{storage_path: string, mime_type: string, file_size: int, original_name: string}
     */
    public function store(UploadedFile $file, int $businessId, string $sourceType): array
    {
        $mimeType = (string) ($file->getMimeType() ?: $file->getClientMimeType());
        $allowedMimes = $this->allowedMimesForSourceType($sourceType);

        if (! in_array($mimeType, $allowedMimes, true) || ! isset(self::ALLOWED_MIME_EXTENSIONS[$mimeType])) {
            throw new InvalidArgumentException("Unsupported or unsafe file MIME type: {$mimeType}");
        }

        $extension = self::ALLOWED_MIME_EXTENSIONS[$mimeType];
        $directory = "business-sources/{$businessId}";
        $safeFilename = Str::uuid()->toString().'.'.$extension;

        $storedPath = Storage::disk(self::DISK)->putFileAs($directory, $file, $safeFilename);

        if (! is_string($storedPath) || $storedPath === '') {
            throw new InvalidArgumentException('Failed to store uploaded file safely.');
        }

        return [
            'storage_path' => $storedPath,
            'mime_type' => $mimeType,
            'file_size' => (int) ($file->getSize() ?? 0),
            'original_name' => $this->sanitizeDisplayName($file->getClientOriginalName(), $safeFilename),
        ];
    }

    /**
     * Delete a stored file from the private disk if present.
     */
    public function delete(?string $storagePath): void
    {
        if ($storagePath === null || $storagePath === '') {
            return;
        }

        $disk = Storage::disk(self::DISK);

        if ($disk->exists($storagePath)) {
            $disk->delete($storagePath);
        }
    }

    /**
     * @return list<string>
     */
    public function allowedMimesForSourceType(string $sourceType): array
    {
        return match ($sourceType) {
            BusinessSource::TYPE_PDF => ['application/pdf'],
            BusinessSource::TYPE_PHOTO => ['image/jpeg', 'image/png', 'image/webp'],
            BusinessSource::TYPE_PRICE_LIST => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
            default => [],
        };
    }

    private function sanitizeDisplayName(?string $originalName, string $fallback): string
    {
        $basename = basename((string) $originalName);
        $clean = preg_replace('/[^\w.\- ()]/u', '_', $basename) ?? '';
        $clean = trim($clean);

        return $clean !== '' ? Str::limit($clean, 240, '') : $fallback;
    }
}
