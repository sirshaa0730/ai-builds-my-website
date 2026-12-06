<?php

namespace App\Modules\Website\Services;

use App\Modules\Business\Models\Business;
use App\Modules\Website\Models\Website;

class VisualIdentityResolver
{
    public const array ALLOWED_APPEARANCE_MODES = ['light', 'dark', 'system'];

    public function __construct(
        private readonly VisualPaletteRegistry $paletteRegistry,
        private readonly TypographyRegistry $typographyRegistry,
        private readonly ColorContrastChecker $contrastChecker,
    ) {}

    /**
     * Resolve complete sanitized visual identity configuration and runtime CSS variables
     * from a Website or snapshot payload, falling back cleanly for legacy records.
     *
     * @param  array<string, mixed>|null  $overrideConfig
     * @return array{
     *     config: array<string, mixed>,
     *     palette: array<string, mixed>,
     *     light_tokens: array<string, string>,
     *     dark_tokens: array<string, string>,
     *     active_tokens: array<string, string>,
     *     appearance_mode: string,
     *     typography: array<string, string>,
     *     contrast_warnings: list<array{pair: string, ratio: float, message: string, suggestion: string}>,
     *     css_vars_light: array<string, string>,
     *     css_vars_dark: array<string, string>
     * }
     */
    public function resolveForWebsite(?Website $website, ?array $overrideConfig = null): array
    {
        $themeKey = (string) ($website?->theme ?? WebsiteThemeRegistry::THEME_MODERN_MINIMAL);
        $fallback = $this->defaultFromTheme($themeKey);

        $rawConfig = $overrideConfig ?? ($website?->visual_identity ?? null);
        $config = $this->sanitizeConfig($rawConfig, $fallback);

        return $this->resolveRenderData($config);
    }

    /**
     * Recommend an evidence-free visual identity from category, verified context, brief, and website purpose without inventing brand colours.
     *
     * @param  array<string, mixed>|null  $context
     * @return array<string, mixed>
     */
    public function recommendForBusiness(
        Business $business,
        ?string $selectedTheme = null,
        ?string $designBrief = null,
        ?array $context = null,
    ): array {
        $effectiveCategory = (string) ($context['business']['category'] ?? $business->category ?? '');
        $effectiveDescription = (string) ($context['business']['description'] ?? $business->description ?? '');
        $offerings = is_array($context['verified_offerings'] ?? null)
            ? implode(' ', $context['verified_offerings'])
            : '';

        $category = strtolower($effectiveCategory);
        $contextSignals = strtolower(trim("{$effectiveCategory} {$effectiveDescription} {$offerings}"));
        $brief = strtolower((string) $designBrief);
        $combined = trim("{$contextSignals} {$brief}");
        $theme = $selectedTheme ?: WebsiteThemeRegistry::THEME_MODERN_MINIMAL;

        $paletteKey = 'cool_winter';
        $appearanceMode = 'light';
        $presetKey = 'modern_sans';
        $rationale = 'Clean readable structure balanced for service clarity.';

        if (preg_match('/bakery|cafe|coffee|restaurant|bistro|food|pastry|pizza|deli|patisserie|catering/', $combined) === 1) {
            $paletteKey = 'warm_autumn';
            $appearanceMode = str_contains($brief, 'dark') ? 'dark' : 'light';
            $presetKey = str_contains($brief, 'friendly') ? 'rounded_friendly' : 'editorial_serif';
            $rationale = 'Warm seasonal palette and editorial typography suited to artisanal food and hospitality.';
        } elseif (preg_match('/architecture|interior|urban design|engineering|design studio|creative studio|photography|portfolio/', $combined) === 1) {
            $paletteKey = str_contains($combined, 'warm') || str_contains($combined, 'earth') ? 'earthy_neutrals' : 'monochrome';
            $appearanceMode = str_contains($brief, 'dark') ? 'dark' : (str_contains($brief, 'light') ? 'light' : 'dark');
            $presetKey = str_contains($brief, 'editorial') ? 'contemporary_magazine' : 'geometric_modern';
            $rationale = 'High-contrast architectural palette paired with geometric display typography.';
        } elseif (preg_match('/law|legal|attorney|solicitor|accounting|tax|audit|finance|advisory|consulting/', $combined) === 1) {
            $paletteKey = 'cool_winter';
            $appearanceMode = str_contains($brief, 'dark') ? 'dark' : 'light';
            $presetKey = str_contains($brief, 'modern') ? 'modern_sans' : 'editorial_serif';
            $rationale = 'Authoritative, trustworthy sapphire palette paired with disciplined editorial typography.';
        } elseif (preg_match('/clinic|dental|medical|doctor|physio|therapy|wellness|healthcare|veterinary/', $combined) === 1) {
            $paletteKey = 'oceanic';
            $appearanceMode = 'light';
            $presetKey = 'modern_sans';
            $rationale = 'Calm oceanic tones and high-legibility sans typography for patient clarity.';
        } elseif (preg_match('/ceramics|pottery|florist|bookstore|bookshop|retail|goods|homeware|artisan|craft/', $combined) === 1) {
            $paletteKey = preg_match('/florist|floral|botanical/', $combined) === 1 ? 'clear_spring' : 'earthy_neutrals';
            $appearanceMode = str_contains($brief, 'dark') ? 'dark' : 'light';
            $presetKey = str_contains($brief, 'script') ? 'readable_script' : 'vintage';
            $rationale = 'Tactile craft palette and warm characterful typography tailored for independent retail.';
        } elseif (preg_match('/luxury|fashion|jewelry|boutique|atelier|spa|fine dining/', $combined) === 1) {
            $paletteKey = str_contains($brief, 'jewel') ? 'jewel_tones' : 'minimal_luxury';
            $appearanceMode = str_contains($brief, 'light') ? 'light' : 'dark';
            $presetKey = 'elegant_luxury';
            $rationale = 'Refined luxury palette and serif pairing tailored for atelier presentation.';
        } elseif (preg_match('/education|academy|school|course|training|coaching|workshop/', $combined) === 1) {
            $paletteKey = str_contains($brief, 'spring') ? 'clear_spring' : 'oceanic';
            $appearanceMode = 'light';
            $presetKey = str_contains($brief, 'script') ? 'readable_script' : 'rounded_friendly';
            $rationale = 'Approachable, high-legibility palette and friendly typography.';
        } elseif (preg_match('/saas|software|tech|cloud|platform|ai|app|analytics/', $combined) === 1) {
            $paletteKey = 'cool_winter';
            $appearanceMode = str_contains($brief, 'dark') ? 'dark' : 'light';
            $presetKey = 'geometric_modern';
            $rationale = 'Crisp geometric typography and structured contrast built for technology offerings.';
        } elseif ($theme !== WebsiteThemeRegistry::THEME_MODERN_MINIMAL) {
            $fromTheme = $this->defaultFromTheme($theme);
            $paletteKey = $fromTheme['palette_key'];
            $appearanceMode = $fromTheme['appearance_mode'];
            $presetKey = $fromTheme['typography']['preset_key'];
        }

        if (str_contains($brief, 'cool winter') || str_contains($brief, 'sapphire')) {
            $paletteKey = 'cool_winter';
        } elseif (str_contains($brief, 'warm summer') || str_contains($brief, 'lavender')) {
            $paletteKey = 'warm_summer';
        } elseif (str_contains($brief, 'warm autumn') || str_contains($brief, 'terracotta')) {
            $paletteKey = 'warm_autumn';
        } elseif (str_contains($brief, 'clear spring') || str_contains($brief, 'coral')) {
            $paletteKey = 'clear_spring';
        } elseif (str_contains($brief, 'pastel')) {
            $paletteKey = 'pastel_dream';
        } elseif (str_contains($brief, 'vintage')) {
            $paletteKey = 'vintage_romance';
            $presetKey = 'vintage';
        } elseif (str_contains($brief, 'gothic')) {
            $paletteKey = 'gothic_elegance';
            $appearanceMode = 'dark';
        }

        $preset = $this->typographyRegistry->getPreset($presetKey);

        return [
            'palette_key' => $paletteKey,
            'appearance_mode' => $appearanceMode,
            'custom_colors' => [],
            'typography' => [
                'preset_key' => $preset['key'],
                'heading_font' => $preset['heading_font'],
                'body_font' => $preset['body_font'],
                'accent_font' => $preset['accent_font'],
                'heading_weight' => $preset['heading_weight'],
                'body_weight' => $preset['body_weight'],
                'heading_scale' => $preset['heading_scale'],
                'body_size' => $preset['body_size'],
                'letter_spacing' => $preset['letter_spacing'],
                'line_height' => $preset['line_height'],
            ],
            'recommended_by_ai' => [
                'palette_key' => $paletteKey,
                'appearance_mode' => $appearanceMode,
                'typography_preset' => $preset['key'],
                'rationale' => $rationale,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultFromTheme(string $theme): array
    {
        $mapping = match ($theme) {
            WebsiteThemeRegistry::THEME_WARM_LOCAL_BUSINESS => ['warm_autumn', 'light', 'editorial_serif'],
            WebsiteThemeRegistry::THEME_ELEGANT_LUXURY => ['minimal_luxury', 'dark', 'elegant_luxury'],
            WebsiteThemeRegistry::THEME_CREATIVE_STUDIO => ['monochrome', 'dark', 'geometric_modern'],
            WebsiteThemeRegistry::THEME_PROFESSIONAL_CORPORATE => ['cool_winter', 'light', 'modern_sans'],
            default => ['oceanic', 'light', 'modern_sans'],
        };

        $preset = $this->typographyRegistry->getPreset($mapping[2]);

        return [
            'palette_key' => $mapping[0],
            'appearance_mode' => $mapping[1],
            'custom_colors' => [],
            'typography' => [
                'preset_key' => $preset['key'],
                'heading_font' => $preset['heading_font'],
                'body_font' => $preset['body_font'],
                'accent_font' => $preset['accent_font'],
                'heading_weight' => $preset['heading_weight'],
                'body_weight' => $preset['body_weight'],
                'heading_scale' => $preset['heading_scale'],
                'body_size' => $preset['body_size'],
                'letter_spacing' => $preset['letter_spacing'],
                'line_height' => $preset['line_height'],
            ],
            'recommended_by_ai' => [
                'palette_key' => $mapping[0],
                'appearance_mode' => $mapping[1],
                'typography_preset' => $preset['key'],
                'rationale' => 'Default theme mapping.',
            ],
        ];
    }

    /**
     * Strictly validate and sanitize stored visual identity JSON against allowlists and #RRGGBB colors.
     *
     * @param  array<string, mixed>|null  $fallback
     * @return array<string, mixed>
     */
    public function sanitizeConfig(mixed $raw, ?array $fallback = null): array
    {
        $base = $fallback ?? $this->defaultFromTheme(WebsiteThemeRegistry::THEME_MODERN_MINIMAL);

        if (! is_array($raw)) {
            return $base;
        }

        $paletteKey = isset($raw['palette_key']) && is_string($raw['palette_key']) && $this->paletteRegistry->exists($raw['palette_key'])
            ? $raw['palette_key']
            : (string) $base['palette_key'];

        $appearanceMode = isset($raw['appearance_mode']) && is_string($raw['appearance_mode']) && in_array($raw['appearance_mode'], self::ALLOWED_APPEARANCE_MODES, true)
            ? $raw['appearance_mode']
            : (string) $base['appearance_mode'];

        $customColors = [];
        if (isset($raw['custom_colors']) && is_array($raw['custom_colors'])) {
            foreach (['primary', 'accent', 'background', 'text_primary', 'text_secondary'] as $colorKey) {
                $hex = $this->contrastChecker->normalizeHex($raw['custom_colors'][$colorKey] ?? null);
                if ($hex !== null) {
                    $customColors[$colorKey] = $hex;
                }
            }
        }

        $rawTypo = is_array($raw['typography'] ?? null) ? $raw['typography'] : [];
        $baseTypo = is_array($base['typography'] ?? null) ? $base['typography'] : $this->typographyRegistry->getPreset('modern_sans');

        $presetKey = isset($rawTypo['preset_key']) && is_string($rawTypo['preset_key']) && in_array($rawTypo['preset_key'], $this->typographyRegistry->presetKeys(), true)
            ? $rawTypo['preset_key']
            : (string) ($baseTypo['preset_key'] ?? 'modern_sans');

        $presetDefaults = $this->typographyRegistry->getPreset($presetKey);

        $headingFont = isset($rawTypo['heading_font']) && is_string($rawTypo['heading_font']) && in_array($rawTypo['heading_font'], $this->typographyRegistry->headingFontKeys(), true)
            ? $rawTypo['heading_font']
            : (string) ($baseTypo['heading_font'] ?? $presetDefaults['heading_font']);

        // Body font strictly enforces body_safe fonts (never script display fonts)
        $bodyFont = isset($rawTypo['body_font']) && is_string($rawTypo['body_font']) && in_array($rawTypo['body_font'], $this->typographyRegistry->bodyFontKeys(), true)
            ? $rawTypo['body_font']
            : (string) ($baseTypo['body_font'] ?? $presetDefaults['body_font']);

        $accentFont = isset($rawTypo['accent_font']) && is_string($rawTypo['accent_font']) && in_array($rawTypo['accent_font'], $this->typographyRegistry->headingFontKeys(), true)
            ? $rawTypo['accent_font']
            : (string) ($baseTypo['accent_font'] ?? $presetDefaults['accent_font']);

        $headingWeight = isset($rawTypo['heading_weight']) && in_array((string) $rawTypo['heading_weight'], TypographyRegistry::ALLOWED_HEADING_WEIGHTS, true)
            ? (string) $rawTypo['heading_weight']
            : (string) ($baseTypo['heading_weight'] ?? $presetDefaults['heading_weight']);

        $bodyWeight = isset($rawTypo['body_weight']) && in_array((string) $rawTypo['body_weight'], TypographyRegistry::ALLOWED_BODY_WEIGHTS, true)
            ? (string) $rawTypo['body_weight']
            : (string) ($baseTypo['body_weight'] ?? $presetDefaults['body_weight']);

        $headingScale = isset($rawTypo['heading_scale']) && array_key_exists((string) $rawTypo['heading_scale'], TypographyRegistry::ALLOWED_HEADING_SCALES)
            ? (string) $rawTypo['heading_scale']
            : (string) ($baseTypo['heading_scale'] ?? $presetDefaults['heading_scale']);

        $bodySize = isset($rawTypo['body_size']) && array_key_exists((string) $rawTypo['body_size'], TypographyRegistry::ALLOWED_BODY_SIZES)
            ? (string) $rawTypo['body_size']
            : (string) ($baseTypo['body_size'] ?? $presetDefaults['body_size']);

        $letterSpacing = isset($rawTypo['letter_spacing']) && array_key_exists((string) $rawTypo['letter_spacing'], TypographyRegistry::ALLOWED_LETTER_SPACINGS)
            ? (string) $rawTypo['letter_spacing']
            : (string) ($baseTypo['letter_spacing'] ?? $presetDefaults['letter_spacing']);

        $lineHeight = isset($rawTypo['line_height']) && array_key_exists((string) $rawTypo['line_height'], TypographyRegistry::ALLOWED_LINE_HEIGHTS)
            ? (string) $rawTypo['line_height']
            : (string) ($baseTypo['line_height'] ?? $presetDefaults['line_height']);

        $recommended = is_array($raw['recommended_by_ai'] ?? null)
            ? $raw['recommended_by_ai']
            : ($base['recommended_by_ai'] ?? []);

        return [
            'palette_key' => $paletteKey,
            'appearance_mode' => $appearanceMode,
            'custom_colors' => $customColors,
            'typography' => [
                'preset_key' => $presetKey,
                'heading_font' => $headingFont,
                'body_font' => $bodyFont,
                'accent_font' => $accentFont,
                'heading_weight' => $headingWeight,
                'body_weight' => $bodyWeight,
                'heading_scale' => $headingScale,
                'body_size' => $bodySize,
                'letter_spacing' => $letterSpacing,
                'line_height' => $lineHeight,
            ],
            'recommended_by_ai' => $recommended,
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public function resolveRenderData(array $config): array
    {
        $palette = $this->paletteRegistry->get((string) $config['palette_key']);
        $custom = is_array($config['custom_colors'] ?? null) ? $config['custom_colors'] : [];
        $appearance = (string) ($config['appearance_mode'] ?? 'light');
        $typo = is_array($config['typography'] ?? null) ? $config['typography'] : [];

        $lightTokens = $this->applyCustomColors($palette['light'], $custom, 'light', $appearance);
        $darkTokens = $this->applyCustomColors($palette['dark'], $custom, 'dark', $appearance);
        $activeTokens = $appearance === 'dark' ? $darkTokens : $lightTokens;

        $warnings = $this->contrastChecker->evaluateTokens($activeTokens);

        $fonts = $this->typographyRegistry->fonts();
        $headingFontCss = $fonts[$typo['heading_font'] ?? 'instrument_sans']['css'] ?? $fonts['instrument_sans']['css'];
        $bodyFontCss = $fonts[$typo['body_font'] ?? 'instrument_sans']['css'] ?? $fonts['instrument_sans']['css'];
        $accentFontCss = $fonts[$typo['accent_font'] ?? 'instrument_sans']['css'] ?? $headingFontCss;

        $hScale = TypographyRegistry::ALLOWED_HEADING_SCALES[$typo['heading_scale'] ?? 'balanced'] ?? TypographyRegistry::ALLOWED_HEADING_SCALES['balanced'];
        $bSize = TypographyRegistry::ALLOWED_BODY_SIZES[$typo['body_size'] ?? 'base']['css'] ?? '1rem';
        $lSpace = TypographyRegistry::ALLOWED_LETTER_SPACINGS[$typo['letter_spacing'] ?? 'normal']['css'] ?? '0em';
        $lHeight = TypographyRegistry::ALLOWED_LINE_HEIGHTS[$typo['line_height'] ?? 'normal']['css'] ?? '1.6';

        $typoVars = [
            '--vi-font-heading' => $headingFontCss,
            '--vi-font-body' => $bodyFontCss,
            '--vi-font-accent' => $accentFontCss,
            '--vi-heading-weight' => (string) ($typo['heading_weight'] ?? '600'),
            '--vi-body-weight' => (string) ($typo['body_weight'] ?? '400'),
            '--vi-h1-size' => $hScale['h1'],
            '--vi-h2-size' => $hScale['h2'],
            '--vi-body-size' => $bSize,
            '--vi-letter-spacing' => $lSpace,
            '--vi-line-height' => $lHeight,
            '--vi-radius' => (string) ($palette['radius'] ?? '0.75rem'),
        ];

        $lightVars = array_merge($this->tokensToCssVars($lightTokens), $typoVars);
        $darkVars = array_merge($this->tokensToCssVars($darkTokens), $typoVars);

        return [
            'config' => $config,
            'palette' => $palette,
            'light_tokens' => $lightTokens,
            'dark_tokens' => $darkTokens,
            'active_tokens' => $activeTokens,
            'appearance_mode' => $appearance,
            'typography' => $typo,
            'contrast_warnings' => $warnings,
            'css_vars_light' => $lightVars,
            'css_vars_dark' => $darkVars,
        ];
    }

    /**
     * @param  array<string, string>  $baseTokens
     * @param  array<string, string>  $custom
     * @return array<string, string>
     */
    private function applyCustomColors(array $baseTokens, array $custom, string $targetVariant, string $selectedMode): array
    {
        if ($custom === []) {
            return $baseTokens;
        }

        // Apply owner background & text overrides faithfully without silently replacing their choice
        $shouldApplySurfaceOverrides = ($selectedMode === $targetVariant) || ($selectedMode === 'system' && $targetVariant === 'light');

        $tokens = $baseTokens;

        if (! empty($custom['primary'])) {
            $tokens['primary'] = $custom['primary'];
            $tokens['button_background'] = $custom['primary'];
            $tokens['link'] = $custom['primary'];
            $tokens['focus_ring'] = $custom['primary'];
            $tokens['primary_text'] = $this->contrastChecker->suggestAccessibleForeground($custom['primary']);
            $tokens['button_text'] = $tokens['primary_text'];
        }

        if (! empty($custom['accent'])) {
            $tokens['accent'] = $custom['accent'];
            $tokens['accent_text'] = $this->contrastChecker->suggestAccessibleForeground($custom['accent']);
        }

        if ($shouldApplySurfaceOverrides) {
            if (! empty($custom['background'])) {
                $tokens['background'] = $custom['background'];
                $tokens['surface'] = $custom['background'];
                $tokens['surface_muted'] = $custom['background'];
            }

            if (! empty($custom['text_primary'])) {
                $tokens['text_primary'] = $custom['text_primary'];
            }

            if (! empty($custom['text_secondary'])) {
                $tokens['text_secondary'] = $custom['text_secondary'];
            }
        }

        return $tokens;
    }

    /**
     * @param  array<string, string>  $tokens
     * @return array<string, string>
     */
    private function tokensToCssVars(array $tokens): array
    {
        return [
            '--vi-bg' => $tokens['background'],
            '--vi-surface' => $tokens['surface'],
            '--vi-surface-muted' => $tokens['surface_muted'],
            '--vi-nav-bg' => $tokens['surface'],
            '--vi-text-primary' => $tokens['text_primary'],
            '--vi-text-secondary' => $tokens['text_secondary'],
            '--vi-primary' => $tokens['primary'],
            '--vi-primary-text' => $tokens['primary_text'],
            '--vi-accent' => $tokens['accent'],
            '--vi-accent-text' => $tokens['accent_text'],
            '--vi-border' => $tokens['border'],
            '--vi-btn-bg' => $tokens['button_background'],
            '--vi-btn-text' => $tokens['button_text'],
            '--vi-link' => $tokens['link'],
            '--vi-focus-ring' => $tokens['focus_ring'],
        ];
    }
}
