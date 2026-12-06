@php
    $extractImgUrl = fn ($entry): ?string => is_array($entry)
        ? (isset($entry['url']) && $payloadValidator->isSafeImageReference($entry['url']) ? $entry['url'] : null)
        : ($payloadValidator->isSafeImageReference($entry) ? $entry : null);
    $heroImage = $extractImgUrl($content['image'] ?? null) ?? $extractImgUrl($content['images'][0] ?? null);
    $ctaLabel = $content['cta_label'] ?? $content['cta_text'] ?? null;
    $ctaUrl = $content['cta_url'] ?? $content['cta_link'] ?? null;
    if ($ctaLabel && ! $ctaUrl && isset($contactAnchor)) {
        $ctaUrl = $contactAnchor;
    }
@endphp

<section id="{{ $anchorId }}" data-section-type="{{ $section->section_type }}" data-layout-variant="{{ $variant }}" class="vi-hero relative overflow-hidden">
    @if ($variant === 'full_bleed')
        @if ($heroImage)
            <div class="relative flex min-h-[380px] items-center @md:min-h-[460px]">
                <img
                    src="{{ $heroImage }}"
                    alt="{{ $section->heading ?: $website->title }}"
                    class="absolute inset-0 h-full w-full object-cover"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/55 to-black/40"></div>
                <div class="relative z-10 mx-auto w-full max-w-6xl px-5 py-16 text-white @md:px-10 @md:py-24">
                    <div class="max-w-2xl">
                        @if ($section->subheading)
                            <span class="vi-accent-font inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-medium backdrop-blur-sm">
                                {{ $section->subheading }}
                            </span>
                        @endif
                        <h1 class="vi-h1 mt-4 break-words">
                            {{ $section->heading ?: $website->title }}
                        </h1>
                        @if ($section->body_content)
                            <p class="mt-4 text-sm leading-relaxed text-white/90 @md:text-lg">
                                {{ $section->body_content }}
                            </p>
                        @endif
                        @if ($ctaLabel)
                            <div class="mt-7">
                                @if ($ctaUrl)
                                    <a href="{{ $ctaUrl }}" class="vi-btn-primary inline-flex items-center px-6 py-3 text-sm font-semibold">
                                        {{ $ctaLabel }}
                                    </a>
                                @else
                                    <span class="vi-btn-primary inline-flex items-center px-6 py-3 text-sm font-semibold">
                                        {{ $ctaLabel }}
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <div class="mx-auto max-w-6xl px-5 py-16 text-center @md:px-10 @md:py-24">
                <div class="mx-auto max-w-3xl">
                    @if ($section->subheading)
                        <span class="vi-badge vi-accent-font inline-flex items-center rounded-full px-3 py-1 text-xs font-medium">
                            {{ $section->subheading }}
                        </span>
                    @endif
                    <h1 class="vi-h1 vi-text-primary mt-4 break-words">
                        {{ $section->heading ?: $website->title }}
                    </h1>
                    @if ($section->body_content)
                        <p class="vi-text-secondary mx-auto mt-4 max-w-2xl text-sm leading-relaxed @md:text-lg">
                            {{ $section->body_content }}
                        </p>
                    @endif
                    @if ($ctaLabel)
                        <div class="mt-7">
                            @if ($ctaUrl)
                                <a href="{{ $ctaUrl }}" class="vi-btn-primary inline-flex items-center px-6 py-3 text-sm font-semibold">
                                    {{ $ctaLabel }}
                                </a>
                            @else
                                <span class="vi-btn-primary inline-flex items-center px-6 py-3 text-sm font-semibold">
                                    {{ $ctaLabel }}
                                </span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @endif
    @elseif ($variant === 'split_left' || $variant === 'split_right')
        <div class="mx-auto max-w-6xl px-5 py-12 @md:px-10 @md:py-20">
            <div class="grid grid-cols-1 items-center gap-8 @lg:grid-cols-12 @lg:gap-12">
                <div class="@lg:col-span-7 {{ $variant === 'split_right' ? '@lg:order-2' : '' }}">
                    @if ($section->subheading)
                        <span class="vi-badge vi-accent-font inline-flex items-center rounded-full px-3 py-1 text-xs font-medium">
                            {{ $section->subheading }}
                        </span>
                    @endif
                    <h1 class="vi-h1 vi-text-primary mt-4 break-words">
                        {{ $section->heading ?: $website->title }}
                    </h1>
                    @if ($section->body_content)
                        <p class="vi-text-secondary mt-4 text-sm leading-relaxed @md:text-base">
                            {{ $section->body_content }}
                        </p>
                    @endif
                    @if ($ctaLabel)
                        <div class="mt-7 flex flex-wrap gap-3">
                            @if ($ctaUrl)
                                <a href="{{ $ctaUrl }}" class="vi-btn-primary inline-flex items-center px-5 py-2.5 text-sm font-semibold">
                                    {{ $ctaLabel }}
                                </a>
                            @else
                                <span class="vi-btn-primary inline-flex items-center px-5 py-2.5 text-sm font-semibold">
                                    {{ $ctaLabel }}
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="@lg:col-span-5 {{ $variant === 'split_right' ? '@lg:order-1' : '' }}">
                    @if ($heroImage)
                        <div class="vi-card overflow-hidden p-0">
                            <img
                                src="{{ $heroImage }}"
                                alt="{{ $section->heading ?: $website->title }}"
                                class="aspect-[4/3] w-full object-cover"
                            >
                        </div>
                    @elseif (! empty($content['items']) && is_array($content['items']))
                        <div class="vi-card space-y-3 p-5">
                            @foreach (array_slice($content['items'], 0, 3) as $highlight)
                                @if (is_array($highlight) && ! empty($highlight['name']))
                                    <div class="vi-border border-b pb-2.5 last:border-b-0 last:pb-0">
                                        <p class="vi-text-primary text-sm font-semibold">{{ $highlight['name'] }}</p>
                                        @if (! empty($highlight['description']))
                                            <p class="vi-text-secondary mt-0.5 text-xs">{{ $highlight['description'] }}</p>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @elseif ($variant === 'editorial')
        <div class="mx-auto max-w-6xl px-5 py-14 @md:px-10 @md:py-24">
            <div class="vi-border border-b pb-8">
                @if ($section->subheading)
                    <p class="vi-accent-text vi-accent-font text-xs font-semibold uppercase tracking-[0.2em]">
                        {{ $section->subheading }}
                    </p>
                @endif
                <h1 class="vi-h1 vi-text-primary mt-3 max-w-4xl break-words">
                    {{ $section->heading ?: $website->title }}
                </h1>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-8 @md:grid-cols-12 @md:items-start">
                <div class="@md:col-span-7">
                    @if ($section->body_content)
                        <p class="vi-text-secondary text-base leading-relaxed @md:text-lg">
                            {{ $section->body_content }}
                        </p>
                    @endif
                    @if ($ctaLabel)
                        <div class="mt-6">
                            @if ($ctaUrl)
                                <a href="{{ $ctaUrl }}" class="vi-btn-primary inline-flex items-center px-5 py-2.5 text-sm font-semibold">
                                    {{ $ctaLabel }}
                                </a>
                            @else
                                <span class="vi-btn-primary inline-flex items-center px-5 py-2.5 text-sm font-semibold">
                                    {{ $ctaLabel }}
                                </span>
                            @endif
                        </div>
                    @endif
                </div>
                @if ($heroImage)
                    <div class="vi-card @md:col-span-5 overflow-hidden p-0">
                        <img
                            src="{{ $heroImage }}"
                            alt="{{ $section->heading ?: $website->title }}"
                            class="aspect-[4/3] w-full object-cover"
                        >
                    </div>
                @endif
            </div>
        </div>
    @else
        {{-- Default: centered --}}
        <div class="mx-auto max-w-5xl px-5 py-14 text-center @md:px-10 @md:py-20">
            @if ($section->subheading)
                <span class="vi-badge vi-accent-font inline-flex items-center rounded-full px-3 py-1 text-xs font-medium">
                    {{ $section->subheading }}
                </span>
            @endif
            <h1 class="vi-h1 vi-text-primary mt-4 break-words">
                {{ $section->heading ?: $website->title }}
            </h1>
            @if ($section->body_content)
                <p class="vi-text-secondary mx-auto mt-4 max-w-2xl text-sm leading-relaxed @md:text-lg">
                    {{ $section->body_content }}
                </p>
            @endif
            @if ($ctaLabel)
                <div class="mt-7 flex justify-center">
                    @if ($ctaUrl)
                        <a href="{{ $ctaUrl }}" class="vi-btn-primary inline-flex items-center px-6 py-3 text-sm font-semibold">
                            {{ $ctaLabel }}
                        </a>
                    @else
                        <span class="vi-btn-primary inline-flex items-center px-6 py-3 text-sm font-semibold">
                            {{ $ctaLabel }}
                        </span>
                    @endif
                </div>
            @endif
            @if ($heroImage)
                <div class="vi-card mx-auto mt-10 max-w-3xl overflow-hidden p-0">
                    <img
                        src="{{ $heroImage }}"
                        alt="{{ $section->heading ?: $website->title }}"
                        class="aspect-[16/9] w-full object-cover"
                    >
                </div>
            @endif
        </div>
    @endif
</section>
