@php
    $isPublic = (bool) ($isPublicView ?? false);
    $navigationData = $navigation ?? ['brand_label' => $website->title ?? '', 'items' => [], 'cta' => null];
    $contactSection = $visibleSections->first(fn ($s) => in_array($s->section_type, [\App\Modules\Website\Models\WebsiteSection::TYPE_CONTACT, \App\Modules\Website\Models\WebsiteSection::TYPE_BUSINESS_INFO], true));
    $contactAnchor = $contactSection ? '#'.$contactSection->anchorId() : null;
    $hasFooter = $visibleSections->contains(fn ($s) => $s->section_type === \App\Modules\Website\Models\WebsiteSection::TYPE_FOOTER);

    $vi = $visualIdentity ?? app(\App\Modules\Website\Services\VisualIdentityResolver::class)->resolveForWebsite($website ?? null);
    $viAppearance = $vi['appearance_mode'] ?? 'light';
    $baseVars = $viAppearance === 'dark' ? $vi['css_vars_dark'] : $vi['css_vars_light'];
    $darkVars = $vi['css_vars_dark'];
    $siteScopeId = 'site-root-'.($website->id ?? 'public');
    $sanitizeCssVal = fn (string $v): string => str_replace(['<', '>', ';', '{', '}'], '', $v);
@endphp

<style data-vi-style-for="{{ $siteScopeId }}">
[data-site-root="{{ $siteScopeId }}"] {
@foreach ($baseVars as $varName => $varValue)
    {{ $varName }}: {!! $sanitizeCssVal((string) $varValue) !!};
@endforeach
}
@if ($viAppearance === 'system')
@media (prefers-color-scheme: dark) {
    [data-site-root="{{ $siteScopeId }}"] {
@foreach ($darkVars as $varName => $varValue)
        {{ $varName }}: {!! $sanitizeCssVal((string) $varValue) !!};
@endforeach
    }
}
@endif
</style>

<div
    id="top"
    data-site-root="{{ $siteScopeId }}"
    data-vi-palette="{{ $vi['config']['palette_key'] ?? 'cool_winter' }}"
    data-vi-appearance="{{ $viAppearance }}"
    class="vi-root {{ $isPublic ? 'min-h-screen' : 'overflow-hidden rounded-2xl border vi-border shadow-2xl' }}"
>
    @if (! $isPublic && $website->status !== \App\Modules\Website\Models\Website::STATUS_PUBLISHED)
        <div class="vi-surface vi-border flex flex-wrap items-center justify-between gap-2 border-b px-4 py-2 text-xs vi-text-primary">
            <span class="font-medium">
                @if ($website->isUnpublished())
                    Preview Mode &mdash; Unpublished (Offline)
                @else
                    Draft Preview &mdash; Unpublished Website
                @endif
            </span>
            <div class="flex flex-wrap items-center gap-2">
                <span class="vi-badge rounded-full px-2.5 py-0.5 text-[11px] font-medium">
                    Theme: {{ $themeTokens['label'] }}
                </span>
                <span class="rounded-full border vi-border px-2.5 py-0.5 text-[11px] font-medium vi-text-secondary" data-vi-active-label>
                    Palette: {{ $vi['palette']['label'] ?? 'Custom' }} &middot; {{ ucfirst($viAppearance) }}
                </span>
            </div>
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
                'muted' => 'vi-surface-muted',
                'accent' => 'vi-accent-band',
                default => '',
            };
            $headingColorClass = $surface === 'accent' ? '' : 'vi-text-primary';
            $mutedTextClass = $surface === 'accent' ? 'opacity-90' : 'vi-text-secondary';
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
                'headingColorClass' => $headingColorClass,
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
            <p class="text-base font-semibold vi-text-primary">No visible sections</p>
            <p class="mt-2 text-sm vi-text-secondary">
                Enable at least one section below or generate the website again.
            </p>
        </div>
    @endforelse

    @if (! $hasFooter && $visibleSections->isNotEmpty())
        <footer class="vi-footer px-5 py-8 @md:px-10">
            <div class="mx-auto flex max-w-6xl flex-col gap-3 text-xs @md:flex-row @md:items-center @md:justify-between">
                <span class="font-medium vi-text-primary">{{ $website->title }}</span>
                <span class="opacity-85">Powered by verified business information</span>
            </div>
        </footer>
    @endif
</div>
