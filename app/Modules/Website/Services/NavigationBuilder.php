<?php

namespace App\Modules\Website\Services;

use App\Modules\Website\Models\Website;
use App\Modules\Website\Models\WebsiteSection;
use Illuminate\Support\Collection;

class NavigationBuilder
{
    /**
     * Build navigation items dynamically from visible website sections.
     *
     * @param  Collection<int, WebsiteSection>  $visibleSections
     * @return array{
     *     brand_label: string,
     *     items: list<array{label: string, href: string, section_type: string}>,
     *     cta: ?array{label: string, href: string}
     * }
     */
    public function build(Website $website, Collection $visibleSections): array
    {
        $navItems = [];

        foreach ($visibleSections as $section) {
            if (! $section->is_visible) {
                continue;
            }

            if (in_array($section->section_type, [WebsiteSection::TYPE_HERO, WebsiteSection::TYPE_FOOTER, WebsiteSection::TYPE_CTA_BANNER], true)) {
                continue;
            }

            $navItems[] = [
                'label' => $section->typeLabel(),
                'href' => '#'.$section->anchorId(),
                'section_type' => $section->section_type,
            ];

            if (count($navItems) >= 6) {
                break;
            }
        }

        $contactSection = $visibleSections->firstWhere('section_type', WebsiteSection::TYPE_CONTACT);
        $cta = $contactSection !== null
            ? ['label' => 'Contact', 'href' => '#'.$contactSection->anchorId()]
            : null;

        return [
            'brand_label' => (string) $website->title,
            'items' => $navItems,
            'cta' => $cta,
        ];
    }
}
