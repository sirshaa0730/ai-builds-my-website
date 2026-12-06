@php
    $items = is_array($content['items'] ?? null) ? $content['items'] : [];
    $cols = (int) ($styleConfig['columns'] ?? 3);
    $gridColsClass = match ($cols) {
        1 => 'grid-cols-1',
        2 => 'grid-cols-1 @md:grid-cols-2',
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
        @if ($variant === 'comparison_table')
            <div class="mt-8 overflow-hidden border {{ $themeTokens['border'] }} {{ $themeTokens['card_bg'] }} {{ $themeTokens['card_radius'] }} {{ $themeTokens['text_primary'] }}">
                <div class="divide-y {{ $themeTokens['border'] }}">
                    @foreach ($items as $item)
                        <div class="grid grid-cols-1 gap-2 p-5 @md:grid-cols-12 @md:items-center @md:gap-4">
                            <div class="min-w-0 @md:col-span-4">
                                <h3 class="text-base font-semibold">{{ $item['name'] ?? 'Plan / Item' }}</h3>
                            </div>
                            <div class="min-w-0 @md:col-span-6">
                                @if (! empty($item['description']))
                                    <p class="text-sm leading-relaxed {{ $themeTokens['text_muted'] }}">{{ $item['description'] }}</p>
                                @endif
                            </div>
                            <div class="@md:col-span-2 @md:text-right">
                                @if (! empty($item['price']))
                                    <span class="inline-flex rounded-full px-3 py-1 text-sm font-bold tabular-nums {{ $themeTokens['badge'] }}">
                                        {{ $item['price'] }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="mt-8 grid gap-5 {{ $gridColsClass }}">
                @foreach ($items as $item)
                    <div class="flex min-w-0 flex-col justify-between p-6 {{ $themeTokens['card_bg'] }} {{ $themeTokens['card_radius'] }} {{ $themeTokens['text_primary'] }}">
                        <div>
                            <h3 class="text-lg font-semibold">{{ $item['name'] ?? 'Item' }}</h3>
                            @if (! empty($item['price']))
                                <p class="mt-2 text-2xl font-bold tabular-nums {{ $themeTokens['accent_text'] }}">{{ $item['price'] }}</p>
                            @endif
                            @if (! empty($item['description']))
                                <p class="mt-3 text-sm leading-relaxed {{ $themeTokens['text_muted'] }}">{{ $item['description'] }}</p>
                            @endif
                        </div>
                        @if (isset($contactAnchor))
                            <div class="mt-5">
                                <a href="{{ $contactAnchor }}" class="inline-flex w-full items-center justify-center px-4 py-2 text-xs font-semibold transition {{ $themeTokens['card_radius'] }} {{ $themeTokens['button_secondary'] }}">
                                    Get in Touch
                                </a>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    @elseif (! $section->body_content)
        <p class="mt-4 text-sm italic {{ $mutedTextClass }}">No verified pricing items added yet.</p>
    @endif
</section>
