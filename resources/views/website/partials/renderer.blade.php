@php
    /** @var \App\Modules\Website\Models\Website $website */
    /** @var \Illuminate\Support\Collection<int, \App\Modules\Website\Models\WebsiteSection> $visibleSections */
    /** @var array<string, mixed> $themeTokens */
    /** @var \App\Modules\Website\Services\WebsitePayloadValidator $payloadValidator */
    $isPublicView = $isPublicView ?? false;
@endphp

<div class="{{ $isPublicView ? 'min-h-screen' : 'overflow-hidden rounded-2xl border '.$themeTokens['border'].' shadow-2xl' }} {{ $themeTokens['page_bg'] }}">
    @unless ($isPublicView)
        {{-- Draft Watermark Banner inside Preview --}}
        <div class="flex flex-wrap items-center justify-between gap-2 border-b {{ $themeTokens['border'] }} px-6 py-3 text-xs {{ $themeTokens['surface_bg'] }}">
            <span class="font-semibold {{ $themeTokens['text_primary'] }}">{{ $website->title }}</span>
            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $themeTokens['badge'] }}">
                {{ $themeTokens['label'] }} &middot; {{ ucfirst($website->status) }} Preview
            </span>
        </div>
    @endunless

    @if ($visibleSections->isEmpty())
        <div class="px-6 py-20 text-center">
            <p class="text-base font-medium {{ $themeTokens['text_primary'] }}">No visible sections available.</p>
            <p class="mt-2 text-sm {{ $themeTokens['text_muted'] }}">
                Enable section visibility or regenerate sections below to preview your website.
            </p>
        </div>
    @else
        @foreach ($visibleSections as $section)
            @php
                $data = is_array($section->content_data) ? $section->content_data : [];
                $items = is_array($data['items'] ?? null) ? $data['items'] : [];
                $images = is_array($data['images'] ?? null) ? $data['images'] : [];
                $socialLinks = is_array($data['social_links'] ?? null) ? $data['social_links'] : [];
            @endphp

            @switch($section->section_type)
                @case('hero')
                    <section data-section-type="hero" class="{{ $themeTokens['hero_bg'] }} px-6 py-16 sm:px-10 sm:py-24">
                        <div class="mx-auto max-w-4xl text-center">
                            @if ($section->subheading)
                                <p class="inline-flex rounded-full px-3 py-1 text-xs font-medium {{ $themeTokens['badge'] }}">
                                    {{ $section->subheading }}
                                </p>
                            @endif

                            @if ($section->heading)
                                <h2 class="mt-4 text-3xl sm:text-5xl {{ $themeTokens['heading_class'] }}">
                                    {{ $section->heading }}
                                </h2>
                            @endif

                            @if ($section->body_content)
                                <p class="mx-auto mt-5 max-w-2xl text-base leading-relaxed opacity-90 sm:text-lg">
                                    {{ $section->body_content }}
                                </p>
                            @endif

                            @if (! empty($data['cta_label']))
                                <div class="mt-8 flex justify-center">
                                    <span class="inline-flex items-center rounded-xl px-6 py-3 text-sm font-semibold shadow-sm {{ $themeTokens['button_primary'] }}">
                                        {{ $data['cta_label'] }}
                                    </span>
                                </div>
                            @endif
                        </div>
                    </section>
                    @break

                @case('services')
                @case('products')
                @case('pricing')
                    <section data-section-type="{{ $section->section_type }}" class="border-t {{ $themeTokens['border'] }} px-6 py-14 sm:px-10">
                        <div class="mx-auto max-w-5xl">
                            <div class="max-w-2xl">
                                @if ($section->heading)
                                    <h3 class="text-2xl {{ $themeTokens['heading_class'] }} {{ $themeTokens['text_primary'] }}">
                                        {{ $section->heading }}
                                    </h3>
                                @endif
                                @if ($section->subheading)
                                    <p class="mt-2 text-sm {{ $themeTokens['text_muted'] }}">{{ $section->subheading }}</p>
                                @endif
                                @if ($section->body_content)
                                    <p class="mt-3 text-sm leading-relaxed {{ $themeTokens['text_muted'] }}">{{ $section->body_content }}</p>
                                @endif
                            </div>

                            @if (! empty($items))
                                <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($items as $item)
                                        <div class="rounded-2xl p-5 {{ $themeTokens['card_bg'] }}">
                                            <div class="flex items-start justify-between gap-3">
                                                <h4 class="text-base font-semibold {{ $themeTokens['text_primary'] }}">
                                                    {{ $item['name'] ?? 'Item' }}
                                                </h4>
                                                @if (! empty($item['price']))
                                                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $themeTokens['badge'] }}">
                                                        {{ $item['price'] }}
                                                    </span>
                                                @endif
                                            </div>
                                            @if (! empty($item['description']))
                                                <p class="mt-2 text-sm leading-relaxed {{ $themeTokens['text_muted'] }}">
                                                    {{ $item['description'] }}
                                                </p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="mt-6 rounded-xl border border-dashed {{ $themeTokens['border'] }} p-6 text-sm {{ $themeTokens['text_muted'] }}">
                                    Verified {{ $section->typeLabel() }} items are not available yet. Confirm facts in the Verification Dashboard to display verified details.
                                </div>
                            @endif

                            @if (! empty($data['verification_notice']))
                                <p class="mt-4 text-xs {{ $themeTokens['accent_text'] }}">{{ $data['verification_notice'] }}</p>
                            @endif
                        </div>
                    </section>
                    @break

                @case('gallery')
                    <section data-section-type="gallery" class="border-t {{ $themeTokens['border'] }} px-6 py-14 sm:px-10">
                        <div class="mx-auto max-w-5xl">
                            @if ($section->heading)
                                <h3 class="text-2xl {{ $themeTokens['heading_class'] }} {{ $themeTokens['text_primary'] }}">
                                    {{ $section->heading }}
                                </h3>
                            @endif
                            @if ($section->subheading)
                                <p class="mt-2 text-sm {{ $themeTokens['text_muted'] }}">{{ $section->subheading }}</p>
                            @endif

                            @php
                                $safeImages = collect($images)->filter(fn ($img) => is_array($img) && $payloadValidator->isSafeImageReference($img['url'] ?? null))->values();
                            @endphp

                            @if ($safeImages->isNotEmpty())
                                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($safeImages as $img)
                                        <figure class="overflow-hidden rounded-2xl {{ $themeTokens['card_bg'] }}">
                                            <img
                                                src="{{ $img['url'] }}"
                                                alt="{{ $img['alt'] ?? 'Business photo' }}"
                                                class="h-48 w-full object-cover"
                                                loading="lazy"
                                            >
                                            @if (! empty($img['alt']))
                                                <figcaption class="px-4 py-2.5 text-xs {{ $themeTokens['text_muted'] }}">
                                                    {{ $img['alt'] }}
                                                </figcaption>
                                            @endif
                                        </figure>
                                    @endforeach
                                </div>
                            @else
                                <div class="mt-6 rounded-xl border border-dashed {{ $themeTokens['border'] }} p-8 text-center text-sm {{ $themeTokens['text_muted'] }}">
                                    No verified photographs uploaded yet. Upload business photos in Source Ingestion to display gallery imagery.
                                </div>
                            @endif
                        </div>
                    </section>
                    @break

                @case('contact')
                @case('location')
                @case('business_info')
                    <section data-section-type="{{ $section->section_type }}" class="border-t {{ $themeTokens['border'] }} px-6 py-14 sm:px-10">
                        <div class="mx-auto max-w-5xl">
                            @if ($section->heading)
                                <h3 class="text-2xl {{ $themeTokens['heading_class'] }} {{ $themeTokens['text_primary'] }}">
                                    {{ $section->heading }}
                                </h3>
                            @endif
                            @if ($section->subheading)
                                <p class="mt-2 text-sm {{ $themeTokens['text_muted'] }}">{{ $section->subheading }}</p>
                            @endif
                            @if ($section->body_content)
                                <p class="mt-3 text-sm leading-relaxed {{ $themeTokens['text_muted'] }}">{{ $section->body_content }}</p>
                            @endif

                            <dl class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                @if (! empty($data['phone']) || ! empty($data['phone_placeholder']))
                                    <div class="rounded-xl p-4 {{ $themeTokens['card_bg'] }}">
                                        <dt class="text-xs font-semibold uppercase tracking-wider {{ $themeTokens['text_muted'] }}">Phone</dt>
                                        <dd class="mt-1 text-sm font-medium {{ $themeTokens['text_primary'] }}">
                                            {{ $data['phone'] ?? $data['phone_placeholder'] }}
                                        </dd>
                                    </div>
                                @endif

                                @if (! empty($data['email']) || ! empty($data['email_placeholder']))
                                    <div class="rounded-xl p-4 {{ $themeTokens['card_bg'] }}">
                                        <dt class="text-xs font-semibold uppercase tracking-wider {{ $themeTokens['text_muted'] }}">Email</dt>
                                        <dd class="mt-1 text-sm font-medium {{ $themeTokens['text_primary'] }}">
                                            {{ $data['email'] ?? $data['email_placeholder'] }}
                                        </dd>
                                    </div>
                                @endif

                                @if (! empty($data['address']) || ! empty($data['address_placeholder']))
                                    <div class="rounded-xl p-4 {{ $themeTokens['card_bg'] }}">
                                        <dt class="text-xs font-semibold uppercase tracking-wider {{ $themeTokens['text_muted'] }}">Address</dt>
                                        <dd class="mt-1 text-sm font-medium {{ $themeTokens['text_primary'] }}">
                                            {{ $data['address'] ?? $data['address_placeholder'] }}
                                        </dd>
                                    </div>
                                @endif

                                @if (! empty($data['business_hours']) || ! empty($data['hours_placeholder']))
                                    <div class="rounded-xl p-4 {{ $themeTokens['card_bg'] }}">
                                        <dt class="text-xs font-semibold uppercase tracking-wider {{ $themeTokens['text_muted'] }}">Hours</dt>
                                        <dd class="mt-1 text-sm font-medium {{ $themeTokens['text_primary'] }}">
                                            {{ $data['business_hours'] ?? $data['hours_placeholder'] }}
                                        </dd>
                                    </div>
                                @endif

                                @if (! empty($data['website']))
                                    <div class="rounded-xl p-4 {{ $themeTokens['card_bg'] }}">
                                        <dt class="text-xs font-semibold uppercase tracking-wider {{ $themeTokens['text_muted'] }}">Website</dt>
                                        <dd class="mt-1 truncate text-sm font-medium {{ $themeTokens['accent_text'] }}">
                                            {{ $data['website'] }}
                                        </dd>
                                    </div>
                                @endif
                            </dl>

                            @if (! empty($socialLinks))
                                <div class="mt-5 flex flex-wrap gap-2">
                                    @foreach ($socialLinks as $social)
                                        <span class="rounded-full px-3 py-1 text-xs {{ $themeTokens['badge'] }}">
                                            {{ $social }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            @if (! empty($data['verification_notice']))
                                <p class="mt-4 text-xs {{ $themeTokens['accent_text'] }}">{{ $data['verification_notice'] }}</p>
                            @endif
                        </div>
                    </section>
                    @break

                @case('footer')
                    <footer data-section-type="footer" class="{{ $themeTokens['footer_bg'] }} px-6 py-8 text-xs sm:px-10">
                        <div class="mx-auto flex max-w-5xl flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <p class="font-semibold">{{ $section->heading ?? $website->title }}</p>
                            <p class="opacity-80">{{ $section->body_content ?? $section->subheading ?? 'Draft preview generated from verified business facts.' }}</p>
                        </div>
                    </footer>
                    @break

                @default
                    <section data-section-type="{{ $section->section_type }}" class="border-t {{ $themeTokens['border'] }} px-6 py-14 sm:px-10">
                        <div class="mx-auto max-w-4xl">
                            @if ($section->heading)
                                <h3 class="text-2xl {{ $themeTokens['heading_class'] }} {{ $themeTokens['text_primary'] }}">
                                    {{ $section->heading }}
                                </h3>
                            @endif
                            @if ($section->subheading)
                                <p class="mt-2 text-sm {{ $themeTokens['text_muted'] }}">{{ $section->subheading }}</p>
                            @endif
                            @if ($section->body_content)
                                <p class="mt-4 text-base leading-relaxed {{ $themeTokens['text_muted'] }}">
                                    {{ $section->body_content }}
                                </p>
                            @else
                                <p class="mt-4 text-sm italic {{ $themeTokens['text_muted'] }}">
                                    Content unavailable for this section.
                                </p>
                            @endif
                        </div>
                    </section>
            @endswitch
        @endforeach
    @endif
</div>
