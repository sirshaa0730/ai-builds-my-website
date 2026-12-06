<?php

namespace App\Modules\Website\Http\Requests;

use App\Modules\Website\Models\WebsiteSection;
use App\Modules\Website\Services\SectionLayoutRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(SectionLayoutRegistry $layoutRegistry): array
    {
        $section = $this->route('section');
        $allowedVariants = $section instanceof WebsiteSection
            ? $layoutRegistry->variantsForType($section->section_type)
            : [];

        $variantRules = ['sometimes', 'nullable', 'string'];
        if ($allowedVariants !== []) {
            $variantRules[] = Rule::in($allowedVariants);
        }

        return [
            'heading' => ['nullable', 'string', 'max:255'],
            'subheading' => ['nullable', 'string', 'max:500'],
            'body_content' => ['nullable', 'string', 'max:4000'],
            'is_visible' => ['sometimes', 'boolean'],
            'display_order' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'layout_variant' => $variantRules,
            'style_config' => ['sometimes', 'array'],
            'style_config.columns' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:4'],
            'style_config.spacing' => ['sometimes', 'nullable', 'string', Rule::in(SectionLayoutRegistry::ALLOWED_SPACINGS)],
            'style_config.alignment' => ['sometimes', 'nullable', 'string', Rule::in(SectionLayoutRegistry::ALLOWED_ALIGNMENTS)],
            'style_config.surface' => ['sometimes', 'nullable', 'string', Rule::in(SectionLayoutRegistry::ALLOWED_SURFACES)],
            'cta_label' => ['sometimes', 'nullable', 'string', 'max:80'],
            'cta_url' => ['sometimes', 'nullable', 'string', 'max:500'],
            'image_media_id' => ['sometimes', 'nullable', 'integer'],
        ];
    }
}
