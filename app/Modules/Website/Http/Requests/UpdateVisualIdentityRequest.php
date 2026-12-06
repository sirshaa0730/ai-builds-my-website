<?php

namespace App\Modules\Website\Http\Requests;

use App\Modules\Website\Services\TypographyRegistry;
use App\Modules\Website\Services\VisualIdentityResolver;
use App\Modules\Website\Services\VisualPaletteRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVisualIdentityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(VisualPaletteRegistry $paletteRegistry, TypographyRegistry $typographyRegistry): array
    {
        $hexRule = ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];

        return [
            'palette_key' => ['required', 'string', Rule::in($paletteRegistry->keys())],
            'appearance_mode' => ['required', 'string', Rule::in(VisualIdentityResolver::ALLOWED_APPEARANCE_MODES)],
            'clear_custom_colors' => ['sometimes', 'boolean'],
            'custom_colors' => ['sometimes', 'array'],
            'custom_colors.primary' => $hexRule,
            'custom_colors.accent' => $hexRule,
            'custom_colors.background' => $hexRule,
            'custom_colors.text_primary' => $hexRule,
            'custom_colors.text_secondary' => $hexRule,
            'typography' => ['sometimes', 'array'],
            'typography.preset_key' => ['sometimes', 'string', Rule::in($typographyRegistry->presetKeys())],
            'typography.heading_font' => ['sometimes', 'string', Rule::in($typographyRegistry->headingFontKeys())],
            'typography.body_font' => ['sometimes', 'string', Rule::in($typographyRegistry->bodyFontKeys())],
            'typography.accent_font' => ['sometimes', 'string', Rule::in($typographyRegistry->headingFontKeys())],
            'typography.heading_weight' => ['sometimes', 'string', Rule::in(TypographyRegistry::ALLOWED_HEADING_WEIGHTS)],
            'typography.body_weight' => ['sometimes', 'string', Rule::in(TypographyRegistry::ALLOWED_BODY_WEIGHTS)],
            'typography.heading_scale' => ['sometimes', 'string', Rule::in(array_keys(TypographyRegistry::ALLOWED_HEADING_SCALES))],
            'typography.body_size' => ['sometimes', 'string', Rule::in(array_keys(TypographyRegistry::ALLOWED_BODY_SIZES))],
            'typography.letter_spacing' => ['sometimes', 'string', Rule::in(array_keys(TypographyRegistry::ALLOWED_LETTER_SPACINGS))],
            'typography.line_height' => ['sometimes', 'string', Rule::in(array_keys(TypographyRegistry::ALLOWED_LINE_HEIGHTS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'custom_colors.*.regex' => 'Custom colours must be valid 6-digit hex codes (e.g. #1D4ED8).',
            'typography.body_font.in' => 'Body typography must use a high-legibility reading font (decorative script fonts are allowed for headings and accents only).',
        ];
    }
}
