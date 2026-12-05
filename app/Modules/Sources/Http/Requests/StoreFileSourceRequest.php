<?php

namespace App\Modules\Sources\Http\Requests;

use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Sources\Services\FileSourceStorageService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFileSourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $sourceType = (string) $this->input('source_type');

        $mimeRules = match ($sourceType) {
            BusinessSource::TYPE_PDF => ['mimetypes:application/pdf', 'extensions:pdf'],
            BusinessSource::TYPE_PHOTO => ['mimetypes:image/jpeg,image/png,image/webp', 'extensions:jpg,jpeg,png,webp'],
            BusinessSource::TYPE_PRICE_LIST => ['mimetypes:application/pdf,image/jpeg,image/png,image/webp', 'extensions:pdf,jpg,jpeg,png,webp'],
            default => ['mimetypes:application/pdf,image/jpeg,image/png,image/webp', 'extensions:pdf,jpg,jpeg,png,webp'],
        };

        return [
            'source_type' => ['required', 'string', Rule::in(BusinessSource::fileTypes())],
            'file' => [
                'required',
                'file',
                'max:'.FileSourceStorageService::MAX_FILE_SIZE_KB,
                ...$mimeRules,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.max' => 'The uploaded file may not exceed 10 MB.',
            'file.mimetypes' => 'Only PDF, JPEG, PNG, and WebP files matching the selected source type are allowed.',
            'file.extensions' => 'Only .pdf, .jpg, .jpeg, .png, and .webp file extensions are allowed.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'source_type' => 'file source type',
            'file' => 'source file',
        ];
    }
}
