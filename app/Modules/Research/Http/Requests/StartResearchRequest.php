<?php

namespace App\Modules\Research\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartResearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'focus_query' => ['nullable', 'string', 'max:120'],
        ];
    }
}
