@php
    $ctaLabel = $content['cta_label'] ?? $content['cta_text'] ?? null;
    $ctaUrl = $content['cta_url'] ?? $content['cta_link'] ?? null;
    if ($ctaLabel && ! $ctaUrl && isset($contactAnchor)) {
        $ctaUrl = $contactAnchor;
    }
@endphp

<section id="{{ $anchorId }}" data-section-type="{{ $section->section_type }}" data-layout-variant="{{ $variant }}" class="mx-auto max-w-6xl px-5 @md:px-10 {{ $spacingClass }}">
    <div class="p-8 text-center @md:p-12 {{ $themeTokens['accent_bg'] }} {{ $themeTokens['card_radius'] }}">
        @if ($section->subheading)
            <p class="text-xs font-semibold uppercase tracking-widest opacity-85">{{ $section->subheading }}</p>
        @endif
        <h2 class="mt-2 text-2xl @md:text-3xl {{ $themeTokens['heading_font'] }} {{ $themeTokens['heading_class'] }}">
            {{ $section->heading }}
        </h2>
        @if ($section->body_content)
            <p class="mx-auto mt-3 max-w-2xl text-sm leading-relaxed opacity-90 @md:text-base">
                {{ $section->body_content }}
            </p>
        @endif
        @if ($ctaLabel)
            <div class="mt-6 flex justify-center">
                @if ($ctaUrl)
                    <a href="{{ $ctaUrl }}" class="inline-flex items-center px-6 py-3 text-sm font-semibold transition {{ $themeTokens['card_radius'] }} {{ $themeTokens['button_secondary'] }}">
                        {{ $ctaLabel }}
                    </a>
                @else
                    <span class="inline-flex items-center px-6 py-3 text-sm font-semibold {{ $themeTokens['card_radius'] }} {{ $themeTokens['button_secondary'] }}">
                        {{ $ctaLabel }}
                    </span>
                @endif
            </div>
        @endif
    </div>
</section>
