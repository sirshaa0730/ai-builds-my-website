@php
    $extractImgUrl = fn ($entry): ?string => is_array($entry)
        ? (isset($entry['url']) && $payloadValidator->isSafeImageReference($entry['url']) ? $entry['url'] : null)
        : ($payloadValidator->isSafeImageReference($entry) ? $entry : null);
    $sectionImage = $extractImgUrl($content['image'] ?? null) ?? $extractImgUrl($content['images'][0] ?? null);
@endphp

<section id="{{ $anchorId }}" data-section-type="{{ $section->section_type }}" data-layout-variant="{{ $variant }}" class="mx-auto max-w-6xl px-5 @md:px-10 {{ $spacingClass }}">
    @if (($variant === 'text_image_split' || $variant === 'image_text_split') && $sectionImage)
        <div class="grid grid-cols-1 items-center gap-8 @md:grid-cols-12">
            <div class="min-w-0 @md:col-span-7 {{ $variant === 'image_text_split' ? '@md:order-2' : '' }}">
                <h2 class="vi-h2 {{ $headingColorClass }}">
                    {{ $section->heading }}
                </h2>
                @if ($section->subheading)
                    <p class="vi-accent-font mt-1.5 text-sm font-medium {{ $mutedTextClass }}">{{ $section->subheading }}</p>
                @endif
                @if ($section->body_content)
                    <p class="mt-4 whitespace-pre-line text-sm leading-relaxed @md:text-base {{ $mutedTextClass }}">
                        {{ $section->body_content }}
                    </p>
                @endif
            </div>
            <div class="@md:col-span-5 {{ $variant === 'image_text_split' ? '@md:order-1' : '' }}">
                <div class="vi-card overflow-hidden p-0">
                    <img
                        src="{{ $sectionImage }}"
                        alt="{{ $section->heading ?: $section->typeLabel() }}"
                        class="aspect-[4/3] w-full object-cover"
                    >
                </div>
            </div>
        </div>
    @elseif ($variant === 'editorial_content')
        <div class="grid grid-cols-1 gap-6 @md:grid-cols-12">
            <div class="min-w-0 @md:col-span-4">
                @if ($section->subheading)
                    <p class="vi-accent-font text-xs font-semibold uppercase tracking-widest {{ $surface === 'accent' ? 'opacity-85' : 'vi-accent-text' }}">
                        {{ $section->subheading }}
                    </p>
                @endif
                <h2 class="vi-h2 mt-2 {{ $headingColorClass }}">
                    {{ $section->heading }}
                </h2>
            </div>
            <div class="min-w-0 @md:col-span-8">
                @if ($section->body_content)
                    <p class="whitespace-pre-line text-sm leading-relaxed @md:text-base {{ $mutedTextClass }}">
                        {{ $section->body_content }}
                    </p>
                @elseif (empty($content['items']))
                    <p class="text-sm italic {{ $mutedTextClass }}">No verified content available for this section yet.</p>
                @endif
            </div>
        </div>
    @else
        <div class="{{ $variant === 'centered_content' || $alignment === 'center' ? 'mx-auto max-w-3xl text-center' : 'max-w-3xl' }}">
            <h2 class="vi-h2 {{ $headingColorClass }}">
                {{ $section->heading }}
            </h2>
            @if ($section->subheading)
                <p class="vi-accent-font mt-1.5 text-sm font-medium {{ $mutedTextClass }}">{{ $section->subheading }}</p>
            @endif
            @if ($section->body_content)
                <p class="mt-4 whitespace-pre-line text-sm leading-relaxed @md:text-base {{ $mutedTextClass }}">
                    {{ $section->body_content }}
                </p>
            @elseif (empty($content['items']))
                <p class="mt-4 text-sm italic {{ $mutedTextClass }}">No verified content available for this section yet.</p>
            @endif
        </div>
    @endif
</section>
