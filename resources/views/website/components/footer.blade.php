@php
    $navData = $navigation ?? ['items' => []];
    $navItems = is_array($navData['items'] ?? null) ? $navData['items'] : [];
    $socialLinks = array_values(array_filter(
        is_array($content['social_links'] ?? null) ? $content['social_links'] : [],
        fn ($url): bool => $payloadValidator->isSafeHttpUrl($url),
    ));
@endphp

<footer id="{{ $anchorId }}" data-section-type="{{ $section->section_type }}" data-layout-variant="{{ $variant }}" class="px-5 py-10 @md:px-10 vi-footer">
    <div class="mx-auto flex max-w-6xl flex-col gap-6 @md:flex-row @md:items-start @md:justify-between">
        <div class="min-w-0 max-w-md space-y-2">
            <p class="text-sm font-semibold vi-heading vi-text-primary">{{ $section->heading ?: $website->title }}</p>
            @if ($section->body_content)
                <p class="text-xs leading-relaxed vi-text-secondary">{{ $section->body_content }}</p>
            @endif
            @if (! empty($content['email']))
                <p class="text-xs">
                    <a href="mailto:{{ $content['email'] }}" class="break-all underline underline-offset-2 vi-link vi-focus">{{ $content['email'] }}</a>
                </p>
            @endif
            @if (! empty($content['phone']))
                <p class="text-xs">
                    <a href="tel:{{ preg_replace('/[^+\d]/', '', $content['phone']) }}" class="underline underline-offset-2 vi-link vi-focus">{{ $content['phone'] }}</a>
                </p>
            @endif
            @if (! empty($socialLinks))
                <div class="flex flex-wrap gap-3 pt-1">
                    @foreach ($socialLinks as $socialUrl)
                        <a href="{{ $socialUrl }}" target="_blank" rel="noopener noreferrer" class="text-xs underline underline-offset-2 vi-link vi-focus">
                            {{ parse_url($socialUrl, PHP_URL_HOST) ?: $socialUrl }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        @if (! empty($navItems))
            <nav aria-label="Footer Navigation" class="flex flex-wrap gap-x-5 gap-y-2 text-xs vi-text-secondary">
                @foreach ($navItems as $item)
                    <a href="{{ $item['href'] }}" class="transition hover:opacity-100 vi-focus">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        @endif

        <p class="text-xs vi-text-secondary">
            &copy; {{ date('Y') }} {{ $website->title }}. Verified business information.
        </p>
    </div>
</footer>
