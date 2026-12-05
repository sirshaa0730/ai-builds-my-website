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
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     description: string,
     *     page_bg: string,
     *     surface_bg: string,
     *     card_bg: string,
     *     border: string,
     *     text_primary: string,
     *     text_muted: string,
     *     accent_bg: string,
     *     accent_text: string,
     *     badge: string,
     *     button_primary: string,
     *     button_secondary: string,
     *     hero_bg: string,
     *     heading_class: string,
     *     footer_bg: string
     * }>
     */
    public function all(): array
    {
        return [
            self::THEME_MODERN_MINIMAL => [
                'key' => self::THEME_MODERN_MINIMAL,
                'label' => 'Modern Minimal',
                'description' => 'Clean whitespace, sharp typography, and crisp neutral contrast.',
                'page_bg' => 'bg-zinc-50 text-zinc-900',
                'surface_bg' => 'bg-white',
                'card_bg' => 'bg-white border border-zinc-200/90 shadow-xs',
                'border' => 'border-zinc-200',
                'text_primary' => 'text-zinc-950',
                'text_muted' => 'text-zinc-600',
                'accent_bg' => 'bg-indigo-600',
                'accent_text' => 'text-indigo-600',
                'badge' => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
                'button_primary' => 'bg-zinc-950 text-white hover:bg-zinc-800',
                'button_secondary' => 'border border-zinc-300 bg-white text-zinc-900 hover:bg-zinc-100',
                'hero_bg' => 'bg-gradient-to-b from-white via-zinc-50 to-zinc-100/80',
                'heading_class' => 'font-semibold tracking-tight',
                'footer_bg' => 'bg-zinc-950 text-zinc-300',
            ],
            self::THEME_ELEGANT_LUXURY => [
                'key' => self::THEME_ELEGANT_LUXURY,
                'label' => 'Elegant Luxury',
                'description' => 'Obsidian palette with warm champagne-gold accents and serif headings.',
                'page_bg' => 'bg-stone-950 text-stone-100',
                'surface_bg' => 'bg-stone-900/90',
                'card_bg' => 'bg-stone-900 border border-amber-500/20 shadow-lg shadow-black/40',
                'border' => 'border-amber-500/20',
                'text_primary' => 'text-stone-50',
                'text_muted' => 'text-stone-300',
                'accent_bg' => 'bg-amber-500',
                'accent_text' => 'text-amber-300',
                'badge' => 'bg-amber-500/10 text-amber-200 border border-amber-400/30',
                'button_primary' => 'bg-amber-400 text-stone-950 hover:bg-amber-300',
                'button_secondary' => 'border border-amber-400/40 bg-transparent text-amber-200 hover:bg-amber-500/10',
                'hero_bg' => 'bg-gradient-to-b from-stone-950 via-stone-900 to-stone-950',
                'heading_class' => 'font-serif font-normal tracking-wide',
                'footer_bg' => 'bg-black text-stone-400 border-t border-amber-500/20',
            ],
            self::THEME_PROFESSIONAL_CORPORATE => [
                'key' => self::THEME_PROFESSIONAL_CORPORATE,
                'label' => 'Professional Corporate',
                'description' => 'Structured navy and slate design built for clarity, trust, and authority.',
                'page_bg' => 'bg-slate-50 text-slate-900',
                'surface_bg' => 'bg-white',
                'card_bg' => 'bg-white border border-slate-200 shadow-sm',
                'border' => 'border-slate-200',
                'text_primary' => 'text-slate-900',
                'text_muted' => 'text-slate-600',
                'accent_bg' => 'bg-sky-700',
                'accent_text' => 'text-sky-700',
                'badge' => 'bg-sky-50 text-sky-800 border border-sky-200',
                'button_primary' => 'bg-slate-900 text-white hover:bg-slate-800',
                'button_secondary' => 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50',
                'hero_bg' => 'bg-gradient-to-br from-slate-900 via-slate-800 to-sky-950 text-white',
                'heading_class' => 'font-bold tracking-tight',
                'footer_bg' => 'bg-slate-900 text-slate-300',
            ],
            self::THEME_WARM_LOCAL_BUSINESS => [
                'key' => self::THEME_WARM_LOCAL_BUSINESS,
                'label' => 'Warm Local Business',
                'description' => 'Inviting cream tones and terracotta accents crafted for neighborhood brands.',
                'page_bg' => 'bg-orange-50/40 text-stone-900',
                'surface_bg' => 'bg-white',
                'card_bg' => 'bg-white border border-orange-200/70 shadow-sm',
                'border' => 'border-orange-200/70',
                'text_primary' => 'text-stone-900',
                'text_muted' => 'text-stone-600',
                'accent_bg' => 'bg-orange-600',
                'accent_text' => 'text-orange-700',
                'badge' => 'bg-orange-100 text-orange-800 border border-orange-200',
                'button_primary' => 'bg-orange-600 text-white hover:bg-orange-500',
                'button_secondary' => 'border border-orange-300 bg-white text-orange-900 hover:bg-orange-50',
                'hero_bg' => 'bg-gradient-to-b from-amber-50 via-orange-50/50 to-white',
                'heading_class' => 'font-semibold tracking-tight',
                'footer_bg' => 'bg-stone-900 text-stone-300',
            ],
            self::THEME_CREATIVE_STUDIO => [
                'key' => self::THEME_CREATIVE_STUDIO,
                'label' => 'Creative Studio',
                'description' => 'Editorial dark canvas with vivid cyan and fuchsia highlights.',
                'page_bg' => 'bg-neutral-950 text-neutral-100',
                'surface_bg' => 'bg-neutral-900',
                'card_bg' => 'bg-neutral-900/90 border border-fuchsia-500/20 shadow-lg',
                'border' => 'border-neutral-800',
                'text_primary' => 'text-white',
                'text_muted' => 'text-neutral-300',
                'accent_bg' => 'bg-fuchsia-500',
                'accent_text' => 'text-cyan-300',
                'badge' => 'bg-fuchsia-500/15 text-fuchsia-200 border border-fuchsia-400/30',
                'button_primary' => 'bg-gradient-to-r from-fuchsia-500 to-cyan-500 text-white hover:opacity-90',
                'button_secondary' => 'border border-neutral-700 bg-neutral-900 text-neutral-100 hover:border-cyan-400',
                'hero_bg' => 'bg-gradient-to-br from-neutral-950 via-fuchsia-950/30 to-cyan-950/30',
                'heading_class' => 'font-bold tracking-tighter',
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

        if (preg_match('/bakery|cafe|coffee|restaurant|salon|florist|shop|local|barber|pizza|deli/', $value) === 1) {
            return self::THEME_WARM_LOCAL_BUSINESS;
        }

        if (preg_match('/luxury|jewelry|spa|boutique|hotel|fine dining|wine|watch|resort/', $value) === 1) {
            return self::THEME_ELEGANT_LUXURY;
        }

        if (preg_match('/law|legal|finance|accounting|clinic|medical|dental|consulting|corporate|insurance|b2b/', $value) === 1) {
            return self::THEME_PROFESSIONAL_CORPORATE;
        }

        if (preg_match('/studio|design|agency|creative|photo|art|architecture|media|branding/', $value) === 1) {
            return self::THEME_CREATIVE_STUDIO;
        }

        return self::THEME_MODERN_MINIMAL;
    }
}
