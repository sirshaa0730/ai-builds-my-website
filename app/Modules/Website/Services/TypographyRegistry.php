<?php

namespace App\Modules\Website\Services;

class TypographyRegistry
{
    public const array ALLOWED_HEADING_WEIGHTS = ['400', '500', '600', '700'];

    public const array ALLOWED_BODY_WEIGHTS = ['400', '500', '600'];

    public const array ALLOWED_HEADING_SCALES = [
        'compact' => ['label' => 'Compact', 'h1' => 'clamp(1.625rem, 3vw, 2.25rem)', 'h2' => 'clamp(1.25rem, 2vw, 1.625rem)'],
        'balanced' => ['label' => 'Balanced', 'h1' => 'clamp(1.875rem, 4vw, 3rem)', 'h2' => 'clamp(1.5rem, 2.5vw, 2rem)'],
        'dramatic' => ['label' => 'Dramatic Display', 'h1' => 'clamp(2.25rem, 5vw, 3.75rem)', 'h2' => 'clamp(1.625rem, 3vw, 2.375rem)'],
    ];

    public const array ALLOWED_BODY_SIZES = [
        'sm' => ['label' => 'Compact (15px)', 'css' => '0.9375rem'],
        'base' => ['label' => 'Standard (16px)', 'css' => '1rem'],
        'lg' => ['label' => 'Editorial (18px)', 'css' => '1.125rem'],
    ];

    public const array ALLOWED_LETTER_SPACINGS = [
        'tight' => ['label' => 'Tight (-0.025em)', 'css' => '-0.025em'],
        'normal' => ['label' => 'Normal (0em)', 'css' => '0em'],
        'wide' => ['label' => 'Wide (0.04em)', 'css' => '0.04em'],
    ];

    public const array ALLOWED_LINE_HEIGHTS = [
        'snug' => ['label' => 'Snug (1.45)', 'css' => '1.45'],
        'normal' => ['label' => 'Balanced (1.6)', 'css' => '1.6'],
        'relaxed' => ['label' => 'Relaxed (1.8)', 'css' => '1.8'],
    ];

    /**
     * Bundled free Bunny font families. `body_safe: false` blocks decorative script fonts from body text.
     *
     * @return array<string, array{key: string, label: string, css: string, category: string, body_safe: bool}>
     */
    public function fonts(): array
    {
        return [
            'instrument_sans' => [
                'key' => 'instrument_sans',
                'label' => 'Instrument Sans',
                'css' => "'Instrument Sans', ui-sans-serif, system-ui, sans-serif",
                'category' => 'Modern Sans',
                'body_safe' => true,
            ],
            'playfair_display' => [
                'key' => 'playfair_display',
                'label' => 'Playfair Display',
                'css' => "'Playfair Display', Georgia, serif",
                'category' => 'Editorial Serif',
                'body_safe' => false,
            ],
            'cormorant_garamond' => [
                'key' => 'cormorant_garamond',
                'label' => 'Cormorant Garamond',
                'css' => "'Cormorant Garamond', 'Playfair Display', Georgia, serif",
                'category' => 'Luxury Serif',
                'body_safe' => true,
            ],
            'lora' => [
                'key' => 'lora',
                'label' => 'Lora',
                'css' => "'Lora', Georgia, serif",
                'category' => 'Readable Serif',
                'body_safe' => true,
            ],
            'space_grotesk' => [
                'key' => 'space_grotesk',
                'label' => 'Space Grotesk',
                'css' => "'Space Grotesk', 'Instrument Sans', ui-sans-serif, sans-serif",
                'category' => 'Geometric Modern',
                'body_safe' => true,
            ],
            'nunito' => [
                'key' => 'nunito',
                'label' => 'Nunito',
                'css' => "'Nunito', 'Instrument Sans', ui-sans-serif, sans-serif",
                'category' => 'Rounded Friendly',
                'body_safe' => true,
            ],
            'syne' => [
                'key' => 'syne',
                'label' => 'Syne',
                'css' => "'Syne', 'Space Grotesk', sans-serif",
                'category' => 'Contemporary Display',
                'body_safe' => false,
            ],
            'dancing_script' => [
                'key' => 'dancing_script',
                'label' => 'Dancing Script',
                'css' => "'Dancing Script', 'Playfair Display', cursive",
                'category' => 'Readable Script (Headings / Accent Only)',
                'body_safe' => false,
            ],
        ];
    }

    /**
     * All 8 required typography pairing categories.
     *
     * @return array<string, array<string, string>>
     */
    public function presets(): array
    {
        return [
            'modern_sans' => [
                'key' => 'modern_sans',
                'label' => 'Modern Sans',
                'description' => 'Clean contemporary sans-serif clarity for SaaS, consulting, and product brands.',
                'heading_font' => 'instrument_sans',
                'body_font' => 'instrument_sans',
                'accent_font' => 'instrument_sans',
                'heading_weight' => '600',
                'body_weight' => '400',
                'heading_scale' => 'balanced',
                'body_size' => 'base',
                'letter_spacing' => 'tight',
                'line_height' => 'normal',
            ],
            'editorial_serif' => [
                'key' => 'editorial_serif',
                'label' => 'Editorial Serif',
                'description' => 'Warm literary contrast pairing Playfair Display titles with Lora reading copy.',
                'heading_font' => 'playfair_display',
                'body_font' => 'lora',
                'accent_font' => 'lora',
                'heading_weight' => '600',
                'body_weight' => '400',
                'heading_scale' => 'balanced',
                'body_size' => 'lg',
                'letter_spacing' => 'normal',
                'line_height' => 'relaxed',
            ],
            'elegant_luxury' => [
                'key' => 'elegant_luxury',
                'label' => 'Elegant Luxury',
                'description' => 'High-contrast Cormorant Garamond headings paired with crisp Instrument Sans body text.',
                'heading_font' => 'cormorant_garamond',
                'body_font' => 'instrument_sans',
                'accent_font' => 'cormorant_garamond',
                'heading_weight' => '600',
                'body_weight' => '400',
                'heading_scale' => 'dramatic',
                'body_size' => 'base',
                'letter_spacing' => 'wide',
                'line_height' => 'relaxed',
            ],
            'readable_script' => [
                'key' => 'readable_script',
                'label' => 'Readable Script',
                'description' => 'Expressive Dancing Script display headings and accents paired with readable Nunito body text.',
                'heading_font' => 'dancing_script',
                'body_font' => 'nunito',
                'accent_font' => 'dancing_script',
                'heading_weight' => '700',
                'body_weight' => '400',
                'heading_scale' => 'dramatic',
                'body_size' => 'base',
                'letter_spacing' => 'normal',
                'line_height' => 'relaxed',
            ],
            'rounded_friendly' => [
                'key' => 'rounded_friendly',
                'label' => 'Rounded Friendly',
                'description' => 'Warm, welcoming Nunito typography suited for schools, bakeries, and community hubs.',
                'heading_font' => 'nunito',
                'body_font' => 'nunito',
                'accent_font' => 'nunito',
                'heading_weight' => '700',
                'body_weight' => '400',
                'heading_scale' => 'balanced',
                'body_size' => 'base',
                'letter_spacing' => 'normal',
                'line_height' => 'relaxed',
            ],
            'geometric_modern' => [
                'key' => 'geometric_modern',
                'label' => 'Geometric Modern',
                'description' => 'Architectural Space Grotesk titles balanced with Instrument Sans technical copy.',
                'heading_font' => 'space_grotesk',
                'body_font' => 'instrument_sans',
                'accent_font' => 'space_grotesk',
                'heading_weight' => '700',
                'body_weight' => '400',
                'heading_scale' => 'dramatic',
                'body_size' => 'base',
                'letter_spacing' => 'tight',
                'line_height' => 'normal',
            ],
            'vintage' => [
                'key' => 'vintage',
                'label' => 'Vintage',
                'description' => 'Classic heritage Playfair Display titles and steady Lora copy with wide tracking.',
                'heading_font' => 'playfair_display',
                'body_font' => 'lora',
                'accent_font' => 'cormorant_garamond',
                'heading_weight' => '700',
                'body_weight' => '400',
                'heading_scale' => 'balanced',
                'body_size' => 'base',
                'letter_spacing' => 'wide',
                'line_height' => 'relaxed',
            ],
            'contemporary_magazine' => [
                'key' => 'contemporary_magazine',
                'label' => 'Contemporary Magazine',
                'description' => 'Bold Syne editorial headlines matched with Instrument Sans layout rhythm.',
                'heading_font' => 'syne',
                'body_font' => 'instrument_sans',
                'accent_font' => 'syne',
                'heading_weight' => '700',
                'body_weight' => '400',
                'heading_scale' => 'dramatic',
                'body_size' => 'base',
                'letter_spacing' => 'tight',
                'line_height' => 'normal',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public function presetKeys(): array
    {
        return array_keys($this->presets());
    }

    /**
     * @return list<string>
     */
    public function headingFontKeys(): array
    {
        return array_keys($this->fonts());
    }

    /**
     * Only body-safe readable fonts (excludes decorative script fonts).
     *
     * @return list<string>
     */
    public function bodyFontKeys(): array
    {
        return array_values(array_keys(array_filter(
            $this->fonts(),
            fn (array $font): bool => $font['body_safe'] === true,
        )));
    }

    /**
     * @return array<string, string>
     */
    public function getPreset(string $key): array
    {
        $presets = $this->presets();

        return $presets[$key] ?? $presets['modern_sans'];
    }
}
