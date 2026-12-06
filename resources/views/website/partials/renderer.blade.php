@php
    $isPublic = (bool) ($isPublicView ?? false);
    $navigationData = $navigation ?? ['brand_label' => $website->title ?? '', 'items' => [], 'cta' => null];
    $contactSection = $visibleSections->first(fn ($s) => in_array($s->section_type, [\App\Modules\Website\Models\WebsiteSection::TYPE_CONTACT, \App\Modules\Website\Models\WebsiteSection::TYPE_BUSINESS_INFO], true));
    $contactAnchor = $contactSection ? '#'.$contactSection->anchorId() : null;
    $hasFooter = $visibleSections->contains(fn ($s) => $s->section_type === \App\Modules\Website\Models\WebsiteSection::TYPE_FOOTER);
@endphp

<div id="top" class="{{ $isPublic ? 'min-h-screen' : 'overflow-hidden rounded-2xl border '.$themeTokens['border'].' shadow-2xl' }} {{ $themeTokens['page_bg'] }} {{ $themeTokens['body_font'] }}">
    @if (! $isPublic && $website->status !== \App\Modules\Website\Models\Website::STATUS_PUBLISHED)
        <div class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-2 text-xs {{ $themeTokens['border'] }} {{ $themeTokens['surface_bg'] }} {{ $themeTokens['text_primary'] }}">
            <span class="font-medium">
                @if ($website->isUnpublished())
                    Preview Mode &mdash; Unpublished (Offline)
                @else
                    Draft Preview &mdash; Unpublished Website
                @endif
            </span>
            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $themeTokens['badge'] }}">
                Theme: {{ $themeTokens['label'] }}
            </span>
        </div>
    @endif

    @include('website.components.navigation', [
        'website' => $website,
        'navigation' => $navigationData,
        'themeTokens' => $themeTokens,
    ])

    @forelse ($visibleSections as $section)
        @php
            $content = is_array($section->content_data) ? $section->content_data : [];
            $styleConfig = is_array($section->style_config) ? $section->style_config : [];
            $variant = isset($layoutRegistry)
                ? $layoutRegistry->resolveVariant($section->section_type, $section->layout_variant)
                : ($section->layout_variant ?: 'default');
            $anchorId = $section->anchorId();
            $spacing = $styleConfig['spacing'] ?? 'normal';
            $spacingClass = match ($spacing) {
                'compact' => 'py-8 @md:py-12',
                'spacious' => 'py-16 @md:py-28',
                default => $themeTokens['section_padding'],
            };
            $surface = $styleConfig['surface'] ?? 'default';
            $surfaceWrapperClass = match ($surface) {
                'muted' => $themeTokens['muted_bg'].' '.$themeTokens['text_primary'],
                'accent' => $themeTokens['accent_bg'],
                default => '',
            };
            $mutedTextClass = $surface === 'accent' ? 'opacity-90' : $themeTokens['text_muted'];
            $alignment = $styleConfig['alignment'] ?? 'left';

            $shared = [
                'section' => $section,
                'website' => $website,
                'content' => $content,
                'styleConfig' => $styleConfig,
                'variant' => $variant,
                'anchorId' => $anchorId,
                'spacingClass' => $spacingClass,
                'surface' => $surface,
                'mutedTextClass' => $mutedTextClass,
                'alignment' => $alignment,
                'themeTokens' => $themeTokens,
                'payloadValidator' => $payloadValidator,
                'contactAnchor' => $contactAnchor,
                'navigation' => $navigationData,
            ];
        @endphp

        @if ($section->section_type === \App\Modules\Website\Models\WebsiteSection::TYPE_HERO)
            @include('website.components.hero', $shared)
        @elseif ($section->section_type === \App\Modules\Website\Models\WebsiteSection::TYPE_FOOTER)
            @include('website.components.footer', $shared)
        @else
            <div class="{{ $surfaceWrapperClass }}">
                @if ($section->section_type === \App\Modules\Website\Models\WebsiteSection::TYPE_ABOUT)
                    @include('website.components.content', $shared)
                @elseif (in_array($section->section_type, [\App\Modules\Website\Models\WebsiteSection::TYPE_FEATURES, \App\Modules\Website\Models\WebsiteSection::TYPE_HOW_IT_WORKS], true))
                    @include('website.components.features', $shared)
                @elseif (in_array($section->section_type, [\App\Modules\Website\Models\WebsiteSection::TYPE_SERVICES, \App\Modules\Website\Models\WebsiteSection::TYPE_PRODUCTS, \App\Modules\Website\Models\WebsiteSection::TYPE_COURSES], true))
                    @include('website.components.cards', $shared)
                @elseif ($section->section_type === \App\Modules\Website\Models\WebsiteSection::TYPE_PRICING)
                    @include('website.components.pricing', $shared)
                @elseif (in_array($section->section_type, [\App\Modules\Website\Models\WebsiteSection::TYPE_GALLERY, \App\Modules\Website\Models\WebsiteSection::TYPE_PORTFOLIO], true))
                    @include('website.components.gallery', $shared)
                @elseif ($section->section_type === \App\Modules\Website\Models\WebsiteSection::TYPE_FAQ)
                    @include('website.components.faq', $shared)
                @elseif ($section->section_type === \App\Modules\Website\Models\WebsiteSection::TYPE_CTA_BANNER)
                    @include('website.components.cta-banner', $shared)
                @elseif (in_array($section->section_type, [\App\Modules\Website\Models\WebsiteSection::TYPE_CONTACT, \App\Modules\Website\Models\WebsiteSection::TYPE_LOCATION, \App\Modules\Website\Models\WebsiteSection::TYPE_BUSINESS_INFO], true))
                    @include('website.components.contact', $shared)
                @endif
            </div>
        @endif
    @empty
        <div class="px-6 py-16 text-center">
            <p class="text-base font-semibold">No visible sections</p>
            <p class="mt-2 text-sm {{ $themeTokens['text_muted'] }}">
                Enable at least one section below or generate the website again.
            </p>
        </div>
    @endforelse

    @if (! $hasFooter && $visibleSections->isNotEmpty())
        <footer class="px-5 py-8 @md:px-10 {{ $themeTokens['footer_bg'] }}">
            <div class="mx-auto flex max-w-6xl flex-col gap-3 text-xs @md:flex-row @md:items-center @md:justify-between">
                <span class="font-medium">{{ $website->title }}</span>
                <span class="opacity-75">Powered by verified business information</span>
            </div>
        </footer>
    @endif
</div>
