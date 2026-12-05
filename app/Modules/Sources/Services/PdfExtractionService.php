<?php

namespace App\Modules\Sources\Services;

use App\Modules\Sources\Models\BusinessSource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Smalot\PdfParser\Parser;
use Throwable;

class PdfExtractionService
{
    public const string DISK = 'local';

    public function __construct(
        private readonly ?Parser $parser = null,
    ) {}

    /**
     * Extract selectable text from a PDF stored on the private disk.
     *
     * @return array{status: string, text: ?string, error: ?string}
     */
    public function extractFromStorage(string $storagePath): array
    {
        $disk = Storage::disk(self::DISK);

        if (! $disk->exists($storagePath)) {
            return [
                'status' => BusinessSource::STATUS_FAILED,
                'text' => null,
                'error' => 'Stored PDF file could not be found for extraction.',
            ];
        }

        try {
            $contents = $disk->get($storagePath);

            if ($contents === null || $contents === '') {
                return [
                    'status' => BusinessSource::STATUS_FAILED,
                    'text' => null,
                    'error' => 'The uploaded PDF file is empty.',
                ];
            }

            $parser = $this->parser ?? new Parser;
            $document = $parser->parseContent($contents);
            $rawText = (string) $document->getText();
            $normalizedText = $this->normalizeText($rawText);

            if ($normalizedText === '') {
                return [
                    'status' => BusinessSource::STATUS_OCR_REQUIRED,
                    'text' => null,
                    'error' => 'No selectable text was found in this PDF. It appears to be a scanned document; OCR is not yet supported.',
                ];
            }

            return [
                'status' => BusinessSource::STATUS_PROCESSED,
                'text' => $normalizedText,
                'error' => null,
            ];
        } catch (Throwable $exception) {
            return [
                'status' => BusinessSource::STATUS_FAILED,
                'text' => null,
                'error' => 'PDF extraction failed: '.Str::limit($exception->getMessage(), 350),
            ];
        }
    }

    private function normalizeText(string $text): string
    {
        $cleaned = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $cleaned = preg_replace("/\r\n|\r/", "\n", $cleaned) ?? $cleaned;
        $cleaned = preg_replace("/\n{3,}/", "\n\n", $cleaned) ?? $cleaned;

        return trim($cleaned);
    }
}
