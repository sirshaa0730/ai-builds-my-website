@php
    $items = is_array($content['items'] ?? null) ? $content['items'] : [];
    $cols = (int) ($styleConfig['columns'] ?? 3);
    $gridColsClass = match ($cols) {
        1 => 'grid-cols-1',
        2 => 'grid-cols-1 @md:grid-cols-2',
        4 => 'grid-cols-1 @sm:grid-cols-2 @lg:grid-cols-4',
        default => 'grid-cols-1 @md:grid-cols-2 @lg:grid-cols-3',
    };
@endphp

<section id="{{ $anchorId }}" data-section-type="{{ $section->section_type }}" data-layout-variant="{{ $variant }}" class="mx-auto max-w-6xl px-5 @md:px-10 {{ $spacingClass }}">
    <div class="{{ $alignment === 'center' ? 'mx-auto max-w-2xl text-center' : 'max-w-2xl' }}">
        <h2 class="text-2xl @md:text-3xl {{ $themeTokens['heading_font'] }} {{ $themeTokens['heading_class'] }}">
            {{ $section->heading }}
        </h2>
        @if ($section->subheading)
            <p class="mt-1.5 text-sm font-medium {{ $mutedTextClass }}">{{ $section->subheading }}</p>
        @endif
        @if ($section->body_content)
            <p class="mt-3 text-sm leading-relaxed {{ $mutedTextClass }}">{{ $section->body_content }}</p>
        @endif
    </div>

    @if (! empty($items))
        @if ($variant === 'numbered_steps')
            <div class="mt-8 grid grid-cols-1 gap-5 @md:grid-cols-3">
                @foreach ($items as $idx => $item)
                    <div class="min-w-0 p-5 {{ $themeTokens['card_bg'] }} {{ $themeTokens['card_radius'] }} {{ $themeTokens['text_primary'] }}">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold {{ $themeTokens['badge'] }}">
                            {{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}
                        </span>
                        <h3 class="mt-3 text-base font-semibold">{{ $item['name'] ?? 'Step' }}</h3>
                        @if (! empty($item['description']))
                            <p class="mt-2 text-sm leading-relaxed {{ $themeTokens['text_muted'] }}">{{ $item['description'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @elseif ($variant === 'feature_rows')
            <div class="mt-8 divide-y border {{ $themeTokens['border'] }} {{ $themeTokens['card_bg'] }} {{ $themeTokens['card_radius'] }} {{ $themeTokens['text_primary'] }}">
                @foreach ($items as $idx => $item)
                    <div class="flex flex-col gap-2 p-5 @md:flex-row @md:items-start @md:justify-between @md:gap-6">
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold">{{ $item['name'] ?? 'Feature' }}</h3>
                            @if (! empty($item['description']))
                                <p class="mt-1 text-sm leading-relaxed {{ $themeTokens['text_muted'] }}">{{ $item['description'] }}</p>
                            @endif
                        </div>
                        @if (! empty($item['price']))
                            <span class="inline-flex shrink-0 items-center rounded-full px-3 py-1 text-xs font-semibold {{ $themeTokens['badge'] }}">
                                {{ $item['price'] }}
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="mt-8 grid gap-5 {{ $gridColsClass }}">
                @foreach ($items as $item)
                    <div class="min-w-0 p-5 {{ $themeTokens['card_bg'] }} {{ $themeTokens['card_radius'] }} {{ $themeTokens['text_primary'] }}">
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-xs font-bold {{ $themeTokens['badge'] }}">
                                &bull;
                            </span>
                            @if (! empty($item['price']))
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $themeTokens['badge'] }}">
                                    {{ $item['price'] }}
                                </span>
                            @endif
                        </div>
                        <h3 class="mt-3 text-base font-semibold">{{ $item['name'] ?? 'Highlight' }}</h3>
                        @if (! empty($item['description']))
                            <p class="mt-1.5 text-sm leading-relaxed {{ $themeTokens['text_muted'] }}">{{ $item['description'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    @elseif (! $section->body_content)
        <p class="mt-4 text-sm italic {{ $mutedTextClass }}">No verified items added to this section yet.</p>
    @endif
</section>
