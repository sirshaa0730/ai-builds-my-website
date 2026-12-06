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
        <h2 class="vi-h2 {{ $headingColorClass }}">
            {{ $section->heading }}
        </h2>
        @if ($section->subheading)
            <p class="vi-accent-font mt-1.5 text-sm font-medium {{ $mutedTextClass }}">{{ $section->subheading }}</p>
        @endif
        @if ($section->body_content)
            <p class="mt-3 text-sm leading-relaxed {{ $mutedTextClass }}">{{ $section->body_content }}</p>
        @endif
    </div>

    @if (! empty($items))
        @if ($variant === 'comparison_table')
            <div class="vi-card mt-8 overflow-hidden p-0">
                <div class="vi-border divide-y">
                    @foreach ($items as $item)
                        <div class="grid grid-cols-1 gap-2 p-5 @md:grid-cols-12 @md:items-center @md:gap-4">
                            <div class="min-w-0 @md:col-span-4">
                                <h3 class="vi-heading vi-text-primary text-base font-semibold">{{ $item['name'] ?? 'Plan / Item' }}</h3>
                            </div>
                            <div class="min-w-0 @md:col-span-6">
                                @if (! empty($item['description']))
                                    <p class="vi-text-secondary text-sm leading-relaxed">{{ $item['description'] }}</p>
                                @endif
                            </div>
                            <div class="@md:col-span-2 @md:text-right">
                                @if (! empty($item['price']))
                                    <span class="vi-badge inline-flex rounded-full px-3 py-1 text-sm font-bold tabular-nums">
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
                    <div class="vi-card flex min-w-0 flex-col justify-between p-6">
                        <div>
                            <h3 class="vi-heading vi-text-primary text-lg font-semibold">{{ $item['name'] ?? 'Item' }}</h3>
                            @if (! empty($item['price']))
                                <p class="vi-accent-text mt-2 text-2xl font-bold tabular-nums">{{ $item['price'] }}</p>
                            @endif
                            @if (! empty($item['description']))
                                <p class="vi-text-secondary mt-3 text-sm leading-relaxed">{{ $item['description'] }}</p>
                            @endif
                        </div>
                        @if (isset($contactAnchor))
                            <div class="mt-5">
                                <a href="{{ $contactAnchor }}" class="vi-btn-secondary inline-flex w-full items-center justify-center px-4 py-2 text-xs font-semibold">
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
