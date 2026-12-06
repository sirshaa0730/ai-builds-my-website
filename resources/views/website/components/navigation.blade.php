@php
    $navData = $navigation ?? ['brand_label' => $website->title ?? '', 'items' => [], 'cta' => null];
    $navItems = is_array($navData['items'] ?? null) ? $navData['items'] : [];
    $navCta = is_array($navData['cta'] ?? null) ? $navData['cta'] : null;
    $navId = 'site-nav-'.($website->id ?? 'public');
@endphp

<header class="vi-nav sticky top-0 z-30">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3.5 @md:px-8">
        <a
            href="#top"
            class="vi-heading vi-focus min-w-0 truncate text-base font-semibold"
        >
            {{ $navData['brand_label'] ?: $website->title }}
        </a>

        @if (! empty($navItems) || $navCta !== null)
            <button
                type="button"
                data-nav-toggle="{{ $navId }}"
                aria-expanded="false"
                aria-controls="{{ $navId }}"
                class="vi-btn-secondary inline-flex shrink-0 items-center justify-center px-2.5 py-1.5 text-xs font-medium @md:hidden"
            >
                Menu
            </button>

            <nav
                aria-label="Website Navigation"
                class="hidden items-center gap-5 @md:flex"
            >
                @foreach ($navItems as $item)
                    <a
                        href="{{ $item['href'] }}"
                        class="vi-focus text-xs font-medium opacity-85 transition hover:opacity-100"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach

                @if ($navCta !== null && ! empty($navCta['label']) && ! empty($navCta['href']))
                    <a
                        href="{{ $navCta['href'] }}"
                        class="vi-btn-primary inline-flex shrink-0 items-center px-3.5 py-1.5 text-xs font-semibold"
                    >
                        {{ $navCta['label'] }}
                    </a>
                @endif
            </nav>
        @endif
    </div>

    @if (! empty($navItems) || $navCta !== null)
        <div
            id="{{ $navId }}"
            data-nav-menu
            class="vi-border hidden border-t px-4 py-3 @md:hidden"
        >
            <nav aria-label="Mobile Website Navigation" class="flex flex-col gap-2.5">
                @foreach ($navItems as $item)
                    <a
                        href="{{ $item['href'] }}"
                        class="vi-focus rounded-md px-2 py-1.5 text-xs font-medium opacity-90 transition hover:opacity-100"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach

                @if ($navCta !== null && ! empty($navCta['label']) && ! empty($navCta['href']))
                    <a
                        href="{{ $navCta['href'] }}"
                        class="vi-btn-primary mt-1 inline-flex items-center justify-center px-3.5 py-2 text-xs font-semibold"
                    >
                        {{ $navCta['label'] }}
                    </a>
                @endif
            </nav>
        </div>
    @endif
</header>
