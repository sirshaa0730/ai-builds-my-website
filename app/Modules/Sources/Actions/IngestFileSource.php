<?php

namespace App\Modules\Sources\Actions;

use App\Modules\Business\Models\Business;
use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Sources\Services\FileSourceStorageService;
use App\Modules\Sources\Services\PdfExtractionService;
use Illuminate\Http\UploadedFile;

class IngestFileSource
{
    public function __construct(
        private readonly FileSourceStorageService $storageService,
        private readonly PdfExtractionService $pdfExtractionService,
    ) {}

    public function execute(Business $business, string $sourceType, UploadedFile $file): BusinessSource
    {
        $stored = $this->storageService->store($file, $business->id, $sourceType);

        $source = new BusinessSource([
            'source_type' => $sourceType,
            'original_name' => $stored['original_name'],
            'storage_path' => $stored['storage_path'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
        ]);

        $source->business_id = $business->id;

        if ($stored['mime_type'] === 'application/pdf') {
            $result = $this->pdfExtractionService->extractFromStorage($stored['storage_path']);
            $source->extraction_status = $result['status'];
            $source->extracted_text = $result['text'];
            $source->extraction_error = $result['error'];
            $source->processed_at = $result['status'] === BusinessSource::STATUS_PROCESSED ? now() : null;
        } else {
            $source->extraction_status = BusinessSource::STATUS_STORED;
            $source->extraction_error = null;
            $source->processed_at = null;
        }

        $source->save();

        return $source;
    }
}
