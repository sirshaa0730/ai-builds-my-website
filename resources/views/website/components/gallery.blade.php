@php
    $galleryUrls = [];
    foreach (is_array($content['images'] ?? null) ? $content['images'] : [] as $entry) {
        $url = is_array($entry) ? ($entry['url'] ?? null) : $entry;
        if ($payloadValidator->isSafeImageReference($url)) {
            $galleryUrls[] = (string) $url;
        }
    }
    if ($galleryUrls === [] && isset($content['image'])) {
        $singleUrl = is_array($content['image']) ? ($content['image']['url'] ?? null) : $content['image'];
        if ($payloadValidator->isSafeImageReference($singleUrl)) {
            $galleryUrls = [(string) $singleUrl];
        }
    }
    $items = is_array($content['items'] ?? null) ? $content['items'] : [];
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

    @if (! empty($galleryUrls))
        @if ($variant === 'masonry')
            <div class="mt-8 columns-1 gap-4 space-y-4 @sm:columns-2 @lg:columns-3">
                @foreach ($galleryUrls as $index => $imageUrl)
                    <div class="break-inside-avoid overflow-hidden border {{ $themeTokens['border'] }} {{ $themeTokens['card_radius'] }}">
                        <img
                            src="{{ $imageUrl }}"
                            alt="{{ $section->heading ?? 'Gallery' }} {{ $index + 1 }}"
                            class="w-full object-cover"
                        >
                    </div>
                @endforeach
            </div>
        @elseif ($variant === 'featured_project')
            @php
                $leadImage = $galleryUrls[0];
                $moreImages = array_slice($galleryUrls, 1);
            @endphp
            <div class="mt-8 space-y-4">
                <div class="overflow-hidden border {{ $themeTokens['border'] }} {{ $themeTokens['card_radius'] }}">
                    <img
                        src="{{ $leadImage }}"
                        alt="{{ $section->heading ?? 'Featured work' }}"
                        class="aspect-[16/9] w-full object-cover"
                    >
                </div>
                @if (! empty($moreImages))
                    <div class="grid grid-cols-1 gap-4 @sm:grid-cols-2 @lg:grid-cols-3">
                        @foreach ($moreImages as $index => $imageUrl)
                            <div class="overflow-hidden border {{ $themeTokens['border'] }} {{ $themeTokens['card_radius'] }}">
                                <img
                                    src="{{ $imageUrl }}"
                                    alt="{{ $section->heading ?? 'Gallery' }} {{ $index + 2 }}"
                                    class="aspect-[4/3] w-full object-cover"
                                >
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <div class="mt-8 grid grid-cols-1 gap-4 @sm:grid-cols-2 @lg:grid-cols-3">
                @foreach ($galleryUrls as $index => $imageUrl)
                    <div class="overflow-hidden border {{ $themeTokens['border'] }} {{ $themeTokens['card_radius'] }}">
                        <img
                            src="{{ $imageUrl }}"
                            alt="{{ $section->heading ?? 'Gallery' }} {{ $index + 1 }}"
                            class="aspect-[4/3] w-full object-cover"
                        >
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    @if (! empty($items))
        <div class="mt-6 grid grid-cols-1 gap-5 {{ $variant === 'featured_project' ? '@md:grid-cols-2' : '@md:grid-cols-2 @lg:grid-cols-3' }}">
            @foreach ($items as $item)
                <article class="min-w-0 p-5 {{ $themeTokens['card_bg'] }} {{ $themeTokens['card_radius'] }} {{ $themeTokens['text_primary'] }}">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="text-base font-semibold">{{ $item['name'] ?? 'Project' }}</h3>
                        @if (! empty($item['price']))
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $themeTokens['badge'] }}">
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

    @if (empty($galleryUrls) && empty($items) && ! $section->body_content)
        <p class="mt-4 text-sm italic {{ $mutedTextClass }}">No approved gallery media or portfolio entries selected yet.</p>
    @endif
</section>
