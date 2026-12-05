<?php

namespace App\Modules\Publishing\Http\Requests;

use App\Modules\Publishing\Services\PublicSlugService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class PublishWebsiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(PublicSlugService $slugService): array
    {
        $business = $this->route('business');
        $websiteId = $business?->website?->id;

        return [
            'slug' => [
                'nullable',
                'string',
                'min:2',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail) use ($slugService, $websiteId): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }

                    $normalized = strtolower(trim($value));

                    if (! $slugService->isValidFormat($normalized)) {
                        $fail('Public slug must use lowercase letters, numbers, and hyphens only (2–100 characters).');

                        return;
                    }

                    if ($slugService->isReserved($normalized)) {
                        $fail("The slug \"{$normalized}\" is reserved and cannot be used.");

                        return;
                    }

                    if (! $slugService->isAvailable($normalized, $websiteId)) {
                        $fail("The slug \"{$normalized}\" is already in use by another website.");
                    }
                },
            ],
        ];
    }
}
