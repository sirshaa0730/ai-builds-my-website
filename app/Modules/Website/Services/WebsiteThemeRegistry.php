<?php

namespace App\Modules\Website\Services;

class WebsiteThemeRegistry
{
    public const string THEME_MODERN_MINIMAL = 'modern_minimal';

    public const string THEME_ELEGANT_LUXURY = 'elegant_luxury';

    public const string THEME_PROFESSIONAL_CORPORATE = 'professional_corporate';

    public const string THEME_WARM_LOCAL_BUSINESS = 'warm_local_business';

    public const string THEME_CREATIVE_STUDIO = 'creative_studio';

    /**
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return [
            self::THEME_MODERN_MINIMAL => [
                'key' => self::THEME_MODERN_MINIMAL,
                'label' => 'Modern Minimal',
                'page_bg' => 'bg-zinc-50 text-zinc-900',
                'surface_bg' => 'bg-white',
                'muted_bg' => 'bg-zinc-100',
                'card_bg' => 'bg-white border border-zinc-200 shadow-xs',
                'border' => 'border-zinc-200',
                'text_primary' => 'text-zinc-950',
                'text_muted' => 'text-zinc-600',
                'accent_bg' => 'bg-indigo-600 text-white',
                'accent_text' => 'text-indigo-600',
                'badge' => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
                'button_primary' => 'bg-zinc-950 text-white hover:bg-zinc-800',
                'button_secondary' => 'border border-zinc-300 bg-white text-zinc-900 hover:bg-zinc-100',
                'hero_bg' => 'bg-gradient-to-b from-white via-zinc-50 to-zinc-100',
                'hero_text' => 'text-zinc-950',
                'hero_muted' => 'text-zinc-600',
                'heading_font' => 'font-sans',
                'body_font' => 'font-sans',
                'heading_class' => 'font-semibold tracking-tight',
                'heading_scale' => 'text-3xl @md:text-5xl',
                'card_radius' => 'rounded-xl',
                'section_padding' => 'py-14 @md:py-20',
                'nav_bg' => 'bg-white/95 border-b border-zinc-200 text-zinc-900',
                'footer_bg' => 'bg-zinc-950 text-zinc-300',
            ],
            self::THEME_ELEGANT_LUXURY => [
                'key' => self::THEME_ELEGANT_LUXURY,
                'label' => 'Elegant Luxury',
                'page_bg' => 'bg-stone-950 text-stone-100',
                'surface_bg' => 'bg-stone-900',
                'muted_bg' => 'bg-stone-900',
                'card_bg' => 'bg-stone-900 border border-amber-500/30 shadow-lg shadow-black/40',
                'border' => 'border-amber-500/25',
                'text_primary' => 'text-stone-50',
                'text_muted' => 'text-stone-300',
                'accent_bg' => 'bg-amber-400 text-stone-950',
                'accent_text' => 'text-amber-300',
                'badge' => 'bg-amber-500/15 text-amber-200 border border-amber-400/35',
                'button_primary' => 'bg-amber-400 text-stone-950 hover:bg-amber-300',
                'button_secondary' => 'border border-amber-400/40 bg-stone-950 text-amber-200 hover:bg-stone-900',
                'hero_bg' => 'bg-gradient-to-b from-stone-950 via-stone-900 to-stone-950',
                'hero_text' => 'text-stone-50',
                'hero_muted' => 'text-stone-300',
                'heading_font' => 'font-[family-name:var(--font-display-serif)]',
                'body_font' => 'font-sans',
                'heading_class' => 'font-normal tracking-wide',
                'heading_scale' => 'text-3xl @md:text-5xl',
                'card_radius' => 'rounded-sm',
                'section_padding' => 'py-16 @md:py-24',
                'nav_bg' => 'bg-stone-950 border-b border-amber-500/25 text-stone-100',
                'footer_bg' => 'bg-black text-stone-400 border-t border-amber-500/25',
            ],
            self::THEME_PROFESSIONAL_CORPORATE => [
                'key' => self::THEME_PROFESSIONAL_CORPORATE,
                'label' => 'Professional Corporate',
                'page_bg' => 'bg-slate-50 text-slate-900',
                'surface_bg' => 'bg-white',
                'muted_bg' => 'bg-slate-100',
                'card_bg' => 'bg-white border border-slate-200 shadow-sm',
                'border' => 'border-slate-200',
                'text_primary' => 'text-slate-900',
                'text_muted' => 'text-slate-600',
                'accent_bg' => 'bg-sky-700 text-white',
                'accent_text' => 'text-sky-700',
                'badge' => 'bg-sky-50 text-sky-800 border border-sky-200',
                'button_primary' => 'bg-sky-700 text-white hover:bg-sky-600',
                'button_secondary' => 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50',
                'hero_bg' => 'bg-gradient-to-br from-slate-900 via-slate-800 to-sky-950',
                'hero_text' => 'text-white',
                'hero_muted' => 'text-slate-200',
                'heading_font' => 'font-sans',
                'body_font' => 'font-sans',
                'heading_class' => 'font-bold tracking-tight',
                'heading_scale' => 'text-3xl @md:text-5xl',
                'card_radius' => 'rounded-lg',
                'section_padding' => 'py-12 @md:py-16',
                'nav_bg' => 'bg-slate-900 border-b border-slate-800 text-white',
                'footer_bg' => 'bg-slate-900 text-slate-300',
            ],
            self::THEME_WARM_LOCAL_BUSINESS => [
                'key' => self::THEME_WARM_LOCAL_BUSINESS,
                'label' => 'Warm Local Business',
                // Opaque cream/sand backgrounds ensure consistent contrast regardless of host wrapper background
                'page_bg' => 'bg-[#FFF9F2] text-stone-900',
                'surface_bg' => 'bg-white',
                'muted_bg' => 'bg-[#FDF1E3]',
                'card_bg' => 'bg-white border border-orange-200 shadow-sm',
                'border' => 'border-orange-200',
                'text_primary' => 'text-stone-900',
                'text_muted' => 'text-stone-700',
                'accent_bg' => 'bg-orange-700 text-white',
                'accent_text' => 'text-orange-700',
                'badge' => 'bg-orange-100 text-orange-900 border border-orange-300',
                'button_primary' => 'bg-orange-700 text-white hover:bg-orange-600',
                'button_secondary' => 'border border-orange-300 bg-white text-orange-900 hover:bg-orange-50',
                'hero_bg' => 'bg-gradient-to-b from-[#FFEFD9] via-[#FFF7ED] to-[#FFF9F2]',
                'hero_text' => 'text-stone-900',
                'hero_muted' => 'text-stone-700',
                'heading_font' => 'font-[family-name:var(--font-editorial-serif)]',
                'body_font' => 'font-sans',
                'heading_class' => 'font-semibold tracking-tight',
                'heading_scale' => 'text-3xl @md:text-5xl',
                'card_radius' => 'rounded-2xl',
                'section_padding' => 'py-14 @md:py-20',
                'nav_bg' => 'bg-[#FFF9F2] border-b border-orange-200 text-stone-900',
                'footer_bg' => 'bg-stone-900 text-stone-200',
            ],
            self::THEME_CREATIVE_STUDIO => [
                'key' => self::THEME_CREATIVE_STUDIO,
                'label' => 'Creative Studio',
                'page_bg' => 'bg-neutral-950 text-neutral-100',
                'surface_bg' => 'bg-neutral-900',
                'muted_bg' => 'bg-neutral-900',
                'card_bg' => 'bg-neutral-900 border border-fuchsia-500/30 shadow-lg',
                'border' => 'border-neutral-800',
                'text_primary' => 'text-white',
                'text_muted' => 'text-neutral-300',
                'accent_bg' => 'bg-gradient-to-r from-fuchsia-600 to-cyan-600 text-white',
                'accent_text' => 'text-cyan-300',
                'badge' => 'bg-fuchsia-500/20 text-fuchsia-200 border border-fuchsia-400/40',
                'button_primary' => 'bg-gradient-to-r from-fuchsia-500 to-cyan-500 text-white hover:opacity-90',
                'button_secondary' => 'border border-neutral-700 bg-neutral-900 text-neutral-100 hover:border-cyan-400',
                'hero_bg' => 'bg-gradient-to-br from-neutral-950 via-[#1E0B2B] to-[#08202C]',
                'hero_text' => 'text-white',
                'hero_muted' => 'text-neutral-300',
                'heading_font' => 'font-[family-name:var(--font-display-grotesk)]',
                'body_font' => 'font-sans',
                'heading_class' => 'font-bold tracking-tighter',
                'heading_scale' => 'text-3xl @md:text-6xl',
                'card_radius' => 'rounded-3xl',
                'section_padding' => 'py-16 @md:py-24',
                'nav_bg' => 'bg-neutral-950 border-b border-neutral-800 text-neutral-100',
                'footer_bg' => 'bg-black text-neutral-400 border-t border-neutral-800',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $theme): array
    {
        $themes = $this->all();

        return $themes[$theme] ?? $themes[self::THEME_MODERN_MINIMAL];
    }

    public function recommendForCategory(?string $category): string
    {
        $value = strtolower((string) $category);

        if ($value === '') {
            return self::THEME_MODERN_MINIMAL;
        }

        if (preg_match('/bakery|cafe|coffee|restaurant|bistro|salon|florist|shop|local|barber|pizza|deli/', $value) === 1) {
            return self::THEME_WARM_LOCAL_BUSINESS;
        }

        if (preg_match('/luxury|jewelry|fashion|boutique|spa|hotel|fine dining|wine|watch|resort/', $value) === 1) {
            return self::THEME_ELEGANT_LUXURY;
        }

        if (preg_match('/law|legal|finance|accounting|clinic|medical|dental|consulting|corporate|insurance|b2b|saas|cloud|enterprise/', $value) === 1) {
            return self::THEME_PROFESSIONAL_CORPORATE;
        }

        if (preg_match('/studio|design|agency|creative|photo|art|architecture|media|branding|portfolio|freelance/', $value) === 1) {
            return self::THEME_CREATIVE_STUDIO;
        }

        return self::THEME_MODERN_MINIMAL;
    }

    public function resolveTheme(?string $selectedTheme, ?string $category, ?string $designBrief = null): string
    {
        if ($selectedTheme !== null && in_array($selectedTheme, $this->keys(), true)) {
            return $selectedTheme;
        }

        $brief = strtolower((string) $designBrief);
        if ($brief !== '') {
            if (preg_match('/luxury|editorial|champagne|serif|fashion|boutique/', $brief) === 1 && ! str_contains($brief, 'minimalist')) {
                return self::THEME_ELEGANT_LUXURY;
            }
            if (preg_match('/dark|futuristic|bold|colourful|colorful|neon|creative|playful/', $brief) === 1) {
                return self::THEME_CREATIVE_STUDIO;
            }
            if (preg_match('/corporate|restrained|enterprise|formal|b2b|trust/', $brief) === 1) {
                return self::THEME_PROFESSIONAL_CORPORATE;
            }
            if (preg_match('/warm|cozy|neighborhood|local|artisanal|bakery|bistro/', $brief) === 1) {
                return self::THEME_WARM_LOCAL_BUSINESS;
            }
            if (preg_match('/minimal|minimalist|clean|airy|modern/', $brief) === 1) {
                return self::THEME_MODERN_MINIMAL;
            }
        }

        return $this->recommendForCategory($category);
    }
}
