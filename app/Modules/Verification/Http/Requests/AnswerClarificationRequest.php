<?php

namespace App\Modules\Verification\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnswerClarificationRequest extends FormRequest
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
            'owner_answer' => ['required', 'string', 'max:2000'],
            'selected_fact_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'owner_answer' => 'clarification answer',
            'selected_fact_id' => 'selected fact',
        ];
    }
}
