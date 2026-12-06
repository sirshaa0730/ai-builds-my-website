@php
    $faqs = is_array($content['faqs'] ?? null) ? $content['faqs'] : [];
    if ($faqs === [] && ! empty($content['items']) && is_array($content['items'])) {
        foreach ($content['items'] as $item) {
            if (is_array($item) && ! empty($item['name'])) {
                $faqs[] = [
                    'question' => $item['name'],
                    'answer' => $item['description'] ?? '',
                ];
            }
        }
    }
@endphp

<section id="{{ $anchorId }}" data-section-type="{{ $section->section_type }}" data-layout-variant="{{ $variant }}" class="mx-auto max-w-4xl px-5 @md:px-10 {{ $spacingClass }}">
    <div class="{{ $alignment === 'center' ? 'text-center' : '' }}">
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

    @if (! empty($faqs))
        <div class="mt-8 space-y-3">
            @foreach ($faqs as $faq)
                <details class="vi-card group p-5">
                    <summary class="vi-text-primary flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-semibold">
                        <span class="min-w-0 break-words">{{ $faq['question'] }}</span>
                        <span class="shrink-0 text-xs opacity-70 transition group-open:rotate-45">+</span>
                    </summary>
                    @if (! empty($faq['answer']))
                        <p class="vi-border vi-text-secondary mt-3 border-t pt-3 text-sm leading-relaxed">
                            {{ $faq['answer'] }}
                        </p>
                    @endif
                </details>
            @endforeach
        </div>
    @elseif (! $section->body_content)
        <p class="mt-4 text-sm italic {{ $mutedTextClass }}">No verified FAQs added yet.</p>
    @endif
</section>
