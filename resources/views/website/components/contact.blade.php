@php
    $contactFields = array_filter([
        'Phone' => $content['phone'] ?? null,
        'Email' => $content['email'] ?? null,
        'Address' => $content['address'] ?? null,
        'Business Hours' => $content['business_hours'] ?? null,
        'Website' => $content['website'] ?? null,
    ], fn ($value): bool => filled($value));
    $socialLinks = array_values(array_filter(
        is_array($content['social_links'] ?? null) ? $content['social_links'] : [],
        fn ($url): bool => $payloadValidator->isSafeHttpUrl($url),
    ));
    $cols = (int) ($styleConfig['columns'] ?? 2);
    $gridColsClass = $cols >= 3 ? 'grid-cols-1 @md:grid-cols-3' : 'grid-cols-1 @md:grid-cols-2';
@endphp

<section id="{{ $anchorId }}" data-section-type="{{ $section->section_type }}" data-layout-variant="{{ $variant }}" class="mx-auto max-w-6xl px-5 @md:px-10 {{ $spacingClass }}">
    <div class="p-6 @md:p-8 {{ $themeTokens['card_bg'] }} {{ $themeTokens['card_radius'] }} {{ $themeTokens['text_primary'] }}">
        <h2 class="text-2xl {{ $themeTokens['heading_font'] }} {{ $themeTokens['heading_class'] }}">
            {{ $section->heading }}
        </h2>
        @if ($section->subheading)
            <p class="mt-1.5 text-sm font-medium {{ $themeTokens['text_muted'] }}">{{ $section->subheading }}</p>
        @endif
        @if ($section->body_content)
            <p class="mt-3 text-sm leading-relaxed {{ $themeTokens['text_muted'] }}">{{ $section->body_content }}</p>
        @endif

        @if (! empty($contactFields))
            <dl class="mt-6 grid gap-4 {{ $gridColsClass }}">
                @foreach ($contactFields as $label => $value)
                    <div class="min-w-0 rounded-xl border p-4 {{ $themeTokens['border'] }}">
                        <dt class="text-xs font-semibold uppercase tracking-wide {{ $themeTokens['text_muted'] }}">{{ $label }}</dt>
                        <dd class="mt-1.5 min-w-0 text-sm font-medium">
                            @if ($label === 'Website' && $payloadValidator->isSafeHttpUrl($value))
                                <a href="{{ $value }}" target="_blank" rel="noopener noreferrer" class="break-all underline underline-offset-4">
                                    {{ $value }}
                                </a>
                            @elseif ($label === 'Email')
                                <a href="mailto:{{ $value }}" class="break-all underline underline-offset-4">
                                    {{ $value }}
                                </a>
                            @elseif ($label === 'Phone')
                                <a href="tel:{{ preg_replace('/[^+\d]/', '', $value) }}" class="break-words underline underline-offset-4">
                                    {{ $value }}
                                </a>
                            @else
                                <span class="break-words">{{ $value }}</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        @endif

        @if (! empty($socialLinks))
            <div class="mt-6 flex flex-wrap gap-3">
                @foreach ($socialLinks as $socialUrl)
                    <a
                        href="{{ $socialUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex max-w-full items-center break-all px-3 py-1.5 text-xs font-medium {{ $themeTokens['card_radius'] }} {{ $themeTokens['button_secondary'] }}"
                    >
                        {{ parse_url($socialUrl, PHP_URL_HOST) ?: $socialUrl }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>
