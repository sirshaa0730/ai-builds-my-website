<?php

namespace App\Modules\Website\Http\Requests;

use App\Modules\Website\Services\WebsiteThemeRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateWebsiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(WebsiteThemeRegistry $themeRegistry): array
    {
        return [
            'theme' => ['nullable', 'string', Rule::in($themeRegistry->keys())],
            'design_brief' => ['nullable', 'string', 'max:500'],
        ];
    }
}
