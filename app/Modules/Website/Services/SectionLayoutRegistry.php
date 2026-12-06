<?php

namespace App\Modules\Website\Services;

use App\Modules\Business\Models\Business;
use App\Modules\Website\Models\WebsiteSection;

class SectionLayoutRegistry
{
    /**
     * Explicitly allowlisted layout variants per section type.
     *
     * @var array<string, list<string>>
     */
    public const array ALLOWED_VARIANTS = [
        WebsiteSection::TYPE_HERO => ['centered', 'split_left', 'split_right', 'full_bleed', 'editorial'],
        WebsiteSection::TYPE_ABOUT => ['text_image_split', 'image_text_split', 'centered_content', 'editorial_content'],
        WebsiteSection::TYPE_FEATURES => ['icon_grid', 'feature_rows', 'numbered_steps', 'grid_3'],
        WebsiteSection::TYPE_HOW_IT_WORKS => ['numbered_steps', 'horizontal_cards', 'feature_rows'],
        WebsiteSection::TYPE_SERVICES => ['grid_2', 'grid_3', 'grid_4', 'horizontal_cards', 'featured_card'],
        WebsiteSection::TYPE_PRODUCTS => ['grid_2', 'grid_3', 'grid_4', 'horizontal_cards', 'featured_card'],
        WebsiteSection::TYPE_COURSES => ['grid_2', 'grid_3', 'horizontal_cards', 'featured_card'],
        WebsiteSection::TYPE_PRICING => ['pricing_cards', 'comparison_table'],
        WebsiteSection::TYPE_PORTFOLIO => ['masonry', 'uniform_grid', 'featured_project', 'image_gallery'],
        WebsiteSection::TYPE_GALLERY => ['image_gallery', 'masonry', 'uniform_grid', 'featured_project'],
        WebsiteSection::TYPE_FAQ => ['faq_list'],
        WebsiteSection::TYPE_CTA_BANNER => ['cta_banner'],
        WebsiteSection::TYPE_BUSINESS_INFO => ['contact_columns', 'grid_2', 'grid_3'],
        WebsiteSection::TYPE_CONTACT => ['contact_columns', 'grid_2', 'grid_3'],
        WebsiteSection::TYPE_LOCATION => ['contact_columns', 'grid_2', 'grid_3'],
        WebsiteSection::TYPE_FOOTER => ['standard'],
    ];

    public const array ALLOWED_SPACINGS = ['compact', 'normal', 'spacious'];

    public const array ALLOWED_ALIGNMENTS = ['left', 'center'];

    public const array ALLOWED_SURFACES = ['default', 'muted', 'accent'];

    /**
     * @return list<string>
     */
    public function variantsForType(string $sectionType): array
    {
        return self::ALLOWED_VARIANTS[$sectionType] ?? ['centered_content'];
    }

    public function defaultVariantForType(string $sectionType): string
    {
        return $this->variantsForType($sectionType)[0];
    }

    public function isValidVariant(string $sectionType, ?string $variant): bool
    {
        if ($variant === null || $variant === '') {
            return false;
        }

        return in_array($variant, $this->variantsForType($sectionType), true);
    }

    public function resolveVariant(string $sectionType, mixed $candidate): string
    {
        if (is_string($candidate) && $this->isValidVariant($sectionType, $candidate)) {
            return $candidate;
        }

        return $this->defaultVariantForType($sectionType);
    }

    /**
     * Validate and sanitize style_config strictly against allowlists.
     *
     * @return array{columns?: int, spacing?: string, alignment?: string, surface?: string}
     */
    public function sanitizeStyleConfig(mixed $rawStyle): array
    {
        if (! is_array($rawStyle)) {
            return [];
        }

        $clean = [];

        if (isset($rawStyle['columns']) && is_numeric($rawStyle['columns'])) {
            $cols = (int) $rawStyle['columns'];
            if ($cols >= 1 && $cols <= 4) {
                $clean['columns'] = $cols;
            }
        }

        if (isset($rawStyle['spacing']) && is_string($rawStyle['spacing']) && in_array($rawStyle['spacing'], self::ALLOWED_SPACINGS, true)) {
            $clean['spacing'] = $rawStyle['spacing'];
        }

        if (isset($rawStyle['alignment']) && is_string($rawStyle['alignment']) && in_array($rawStyle['alignment'], self::ALLOWED_ALIGNMENTS, true)) {
            $clean['alignment'] = $rawStyle['alignment'];
        }

        if (isset($rawStyle['surface']) && is_string($rawStyle['surface']) && in_array($rawStyle['surface'], self::ALLOWED_SURFACES, true)) {
            $clean['surface'] = $rawStyle['surface'];
        }

        return $clean;
    }

    /**
     * Recommend extensible section and layout guidance combining category, verified description, offerings, and design brief.
     *
     * @param  array<string, mixed>  $context
     * @return array{recommended_sections: list<string>, layout_hints: array<string, string>}
     */
    public function recommendProfile(Business $business, array $context = [], ?string $designBrief = null): array
    {
        $combinedSignal = implode(' ', array_filter([
            (string) ($context['business']['category'] ?? $business->category ?? ''),
            (string) ($context['business']['description'] ?? $business->description ?? ''),
            implode(' ', is_array($context['verified_offerings'] ?? null) ? $context['verified_offerings'] : []),
            (string) ($designBrief ?? ''),
        ]));

        return $this->recommendProfileForCategory($combinedSignal);
    }

    /**
     * Recommend category-appropriate section sets and layout preferences without hardcoding content.
     *
     * @return array{recommended_sections: list<string>, layout_hints: array<string, string>}
     */
    public function recommendProfileForCategory(?string $category): array
    {
        $value = strtolower((string) $category);

        if (preg_match('/restaurant|bistro|bakery|cafe|coffee|pizza|dining|patisserie|catering|kitchen/', $value) === 1) {
            return [
                'recommended_sections' => ['hero', 'about', 'products', 'pricing', 'gallery', 'business_info', 'location', 'contact', 'footer'],
                'layout_hints' => [
                    'hero' => 'full_bleed',
                    'products' => 'horizontal_cards',
                    'pricing' => 'pricing_cards',
                    'gallery' => 'uniform_grid',
                ],
            ];
        }

        if (preg_match('/law|legal|attorney|solicitor|barrister|accounting|tax|audit|finance|advisory|wealth|consulting|insurance/', $value) === 1) {
            return [
                'recommended_sections' => ['hero', 'services', 'about', 'features', 'how_it_works', 'faq', 'cta_banner', 'contact', 'footer'],
                'layout_hints' => [
                    'hero' => 'editorial',
                    'about' => 'editorial_content',
                    'services' => 'grid_2',
                    'features' => 'feature_rows',
                    'how_it_works' => 'numbered_steps',
                ],
            ];
        }

        if (preg_match('/clinic|dental|medical|doctor|physio|chiropractic|therapy|wellness|healthcare|veterinary|optometry/', $value) === 1) {
            return [
                'recommended_sections' => ['hero', 'services', 'about', 'how_it_works', 'features', 'faq', 'location', 'contact', 'footer'],
                'layout_hints' => [
                    'hero' => 'split_left',
                    'services' => 'grid_3',
                    'about' => 'text_image_split',
                    'how_it_works' => 'numbered_steps',
                ],
            ];
        }

        if (preg_match('/fashion|boutique|apparel|clothing|jewelry|luxury|atelier|tailor/', $value) === 1) {
            return [
                'recommended_sections' => ['hero', 'products', 'gallery', 'about', 'business_info', 'contact', 'footer'],
                'layout_hints' => [
                    'hero' => 'editorial',
                    'about' => 'image_text_split',
                    'products' => 'featured_card',
                    'gallery' => 'masonry',
                ],
            ];
        }

        if (preg_match('/ceramics|pottery|florist|bookstore|bookshop|retail|goods|homeware|artisan|store|shop/', $value) === 1) {
            return [
                'recommended_sections' => ['hero', 'products', 'about', 'gallery', 'business_info', 'contact', 'footer'],
                'layout_hints' => [
                    'hero' => 'split_left',
                    'products' => 'featured_card',
                    'about' => 'text_image_split',
                    'gallery' => 'masonry',
                ],
            ];
        }

        if (preg_match('/saas|software|tech|cloud|platform|ai|app|analytics|cybersecurity|devtools/', $value) === 1) {
            return [
                'recommended_sections' => ['hero', 'features', 'how_it_works', 'services', 'pricing', 'faq', 'cta_banner', 'contact', 'footer'],
                'layout_hints' => [
                    'hero' => 'split_left',
                    'features' => 'icon_grid',
                    'how_it_works' => 'numbered_steps',
                    'pricing' => 'comparison_table',
                ],
            ];
        }

        if (preg_match('/architecture|interior|design studio|engineering|urban design|landscape/', $value) === 1) {
            return [
                'recommended_sections' => ['hero', 'portfolio', 'services', 'about', 'gallery', 'location', 'contact', 'footer'],
                'layout_hints' => [
                    'hero' => 'split_right',
                    'portfolio' => 'featured_project',
                    'services' => 'grid_3',
                    'about' => 'text_image_split',
                ],
            ];
        }

        if (preg_match('/education|academy|learning|course|school|training|coaching|workshop/', $value) === 1) {
            return [
                'recommended_sections' => ['hero', 'courses', 'features', 'how_it_works', 'pricing', 'faq', 'cta_banner', 'contact', 'footer'],
                'layout_hints' => [
                    'hero' => 'split_left',
                    'courses' => 'grid_2',
                    'features' => 'feature_rows',
                    'how_it_works' => 'numbered_steps',
                ],
            ];
        }

        if (preg_match('/portfolio|freelance|photographer|artist|creative|consultant|illustrator|agency/', $value) === 1) {
            return [
                'recommended_sections' => ['hero', 'about', 'portfolio', 'services', 'cta_banner', 'contact', 'footer'],
                'layout_hints' => [
                    'hero' => 'editorial',
                    'about' => 'editorial_content',
                    'portfolio' => 'masonry',
                    'services' => 'grid_2',
                ],
            ];
        }

        return [
            'recommended_sections' => ['hero', 'about', 'services', 'features', 'contact', 'footer'],
            'layout_hints' => [
                'hero' => 'centered',
                'about' => 'centered_content',
                'services' => 'grid_3',
            ],
        ];
    }
}
