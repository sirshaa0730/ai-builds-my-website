@php
    $items = is_array($content['items'] ?? null) ? $content['items'] : [];
    $defaultCols = match ($variant) {
        'grid_2' => 2,
        'grid_4' => 4,
        default => 3,
    };
    $cols = (int) ($styleConfig['columns'] ?? $defaultCols);
    $gridColsClass = match ($cols) {
        1 => 'grid-cols-1',
        2 => 'grid-cols-1 @md:grid-cols-2',
        4 => 'grid-cols-1 @sm:grid-cols-2 @lg:grid-cols-4',
        default => 'grid-cols-1 @md:grid-cols-2 @lg:grid-cols-3',
    };
    $rawSecImg = $content['image'] ?? null;
    $candidateImg = is_array($rawSecImg) ? ($rawSecImg['url'] ?? null) : $rawSecImg;
    $sectionImage = $payloadValidator->isSafeImageReference($candidateImg) ? $candidateImg : null;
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
        @if ($variant === 'horizontal_cards')
            <div class="mt-8 grid grid-cols-1 gap-4 @md:grid-cols-2">
                @foreach ($items as $item)
                    <article class="flex min-w-0 flex-col justify-between gap-2 p-5 {{ $themeTokens['card_bg'] }} {{ $themeTokens['card_radius'] }} {{ $themeTokens['text_primary'] }}">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-base font-semibold">{{ $item['name'] ?? 'Offering' }}</h3>
                            @if (! empty($item['price']))
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums {{ $themeTokens['badge'] }}">
                                    {{ $item['price'] }}
                                </span>
                            @endif
                        </div>
                        @if (! empty($item['description']))
                            <p class="text-sm leading-relaxed {{ $themeTokens['text_muted'] }}">{{ $item['description'] }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        @elseif ($variant === 'featured_card')
            @php
                $leadItem = $items[0] ?? null;
                $restItems = array_slice($items, 1);
            @endphp
            @if ($leadItem)
                <div class="mt-8 overflow-hidden p-6 {{ $themeTokens['card_bg'] }} {{ $themeTokens['card_radius'] }} {{ $themeTokens['text_primary'] }}">
                    <div class="grid grid-cols-1 items-center gap-6 @md:grid-cols-12">
                        <div class="min-w-0 {{ $sectionImage ? '@md:col-span-7' : '@md:col-span-12' }}">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <h3 class="text-xl font-semibold {{ $themeTokens['heading_font'] }}">{{ $leadItem['name'] ?? 'Featured' }}</h3>
                                @if (! empty($leadItem['price']))
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold tabular-nums {{ $themeTokens['badge'] }}">
                                        {{ $leadItem['price'] }}
                                    </span>
                                @endif
                            </div>
                            @if (! empty($leadItem['description']))
                                <p class="mt-2.5 text-sm leading-relaxed {{ $themeTokens['text_muted'] }}">{{ $leadItem['description'] }}</p>
                            @endif
                        </div>
                        @if ($sectionImage)
                            <div class="@md:col-span-5 overflow-hidden border {{ $themeTokens['border'] }} {{ $themeTokens['card_radius'] }}">
                                <img src="{{ $sectionImage }}" alt="{{ $leadItem['name'] ?? $section->heading }}" class="aspect-[4/3] w-full object-cover">
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            @if (! empty($restItems))
                <div class="mt-5 grid gap-5 {{ $gridColsClass }}">
                    @foreach ($restItems as $item)
                        <article class="min-w-0 p-5 {{ $themeTokens['card_bg'] }} {{ $themeTokens['card_radius'] }} {{ $themeTokens['text_primary'] }}">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-base font-semibold">{{ $item['name'] ?? 'Offering' }}</h3>
                                @if (! empty($item['price']))
                                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums {{ $themeTokens['badge'] }}">
                                        {{ $item['price'] }}
                                    </span>
                                @endif
                            </div>
                            @if (! empty($item['description']))
                                <p class="mt-2 text-sm leading-relaxed {{ $themeTokens['text_muted'] }}">{{ $item['description'] }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        @else
            <div class="mt-8 grid gap-5 {{ $gridColsClass }}">
                @foreach ($items as $item)
                    <article class="min-w-0 p-5 {{ $themeTokens['card_bg'] }} {{ $themeTokens['card_radius'] }} {{ $themeTokens['text_primary'] }}">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="text-base font-semibold">{{ $item['name'] ?? 'Offering' }}</h3>
                            @if (! empty($item['price']))
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums {{ $themeTokens['badge'] }}">
                                    {{ $item['price'] }}
                                </span>
                            @endif
                        </div>
                        @if (! empty($item['description']))
                            <p class="mt-2 text-sm leading-relaxed {{ $themeTokens['text_muted'] }}">{{ $item['description'] }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    @elseif (! $section->body_content)
        <p class="mt-4 text-sm italic {{ $mutedTextClass }}">No verified items added to this section yet.</p>
    @endif
</section>
