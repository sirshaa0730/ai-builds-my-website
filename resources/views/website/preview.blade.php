@extends('layouts.app')

@section('title', "Website Preview — {$business->name}")

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
        {{-- Studio Header --}}
        <div class="mb-6 flex flex-col gap-4 border-b border-slate-800 pb-6 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-indigo-400">
                        Step 4 &middot; AI Website Generation &amp; Live Preview
                    </p>
                    @if ($website && $website->isPublished())
                        <span class="rounded-full border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-emerald-300">
                            Published &middot; v{{ $website->published_version }}
                        </span>
                    @elseif ($website && $website->isUnpublished())
                        <span class="rounded-full border border-slate-600 bg-slate-800 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-slate-300">
                            Unpublished
                        </span>
                    @else
                        <span class="rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-amber-300">
                            Draft &middot; Unpublished
                        </span>
                    @endif
                    @if ($website)
                        <span class="rounded-full border border-cyan-500/30 bg-cyan-500/10 px-2.5 py-0.5 text-[11px] font-medium text-cyan-300">
                            {{ ucfirst($website->generation_status) }}
                        </span>
                    @endif
                </div>

                <h1 class="mt-1.5 text-2xl font-semibold tracking-tight text-white sm:text-3xl">
                    {{ $website?->title ?? $business->name }}
                </h1>
                <p class="mt-1 text-xs text-slate-400">
                    Active theme: <strong class="text-slate-200">{{ $themeTokens['label'] }}</strong>
                    <span class="mx-2 text-slate-600">&middot;</span>
                    Verified facts available: <strong class="text-slate-200">{{ count($context['verified_facts']) }}</strong>
                    @if (! empty($context['conflicted_fields']))
                        <span class="mx-2 text-slate-600">&middot;</span>
                        <span class="text-amber-300">Active conflicts excluded: {{ implode(', ', $context['conflicted_fields']) }}</span>
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a
                    href="{{ route('businesses.verification.index', $business) }}"
                    class="inline-flex items-center rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2 text-xs font-medium text-slate-300 transition hover:border-slate-600 hover:text-white"
                >
                    &larr; Verification Dashboard
                </a>
                <a
                    href="{{ route('businesses.sources.index', $business) }}"
                    class="inline-flex items-center rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2 text-xs font-medium text-slate-300 transition hover:border-slate-600 hover:text-white"
                >
                    Sources
                </a>
            </div>
        </div>

        @if (session('status'))
            <div role="status" class="mb-6 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-5 py-4 text-sm text-emerald-100">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-2xl border border-rose-500/30 bg-rose-500/10 p-5 text-sm text-rose-100">
                <p class="font-semibold text-rose-200">Unable to complete website action:</p>
                <ul class="mt-2 list-disc space-y-1 pl-4 text-xs text-rose-200/90">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Generation & Viewport Control Bar --}}
        <div class="mb-6 flex flex-col gap-5 rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <form
                    action="{{ route('businesses.website.generate', $business) }}"
                    method="POST"
                    data-loading-form
                    class="flex-1 space-y-3"
                >
                    @csrf
                    <div class="flex flex-wrap items-center gap-3">
                        <label for="theme" class="text-xs font-medium text-slate-300">Theme:</label>
                        <select
                            id="theme"
                            name="theme"
                            class="rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white focus:border-indigo-400 focus:outline-none"
                        >
                            <option value="" @selected($website === null)>Auto (match design brief &amp; category)</option>
                            @foreach ($themes as $key => $theme)
                                <option value="{{ $key }}" @selected($website !== null && $activeThemeKey === $key)>
                                    {{ $theme['label'] }}@if ($key === $recommendedTheme) (Recommended)@endif
                                </option>
                            @endforeach
                        </select>

                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-indigo-500/20 transition hover:bg-indigo-400 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <span data-label-default>{{ $website ? 'Regenerate Entire Website' : 'Generate Draft Website with AI' }}</span>
                            <span data-label-loading class="hidden items-center gap-2">Generating Website...</span>
                        </button>
                    </div>

                    <div>
                        <label for="design_brief" class="block text-xs font-medium text-slate-300">
                            Custom Design Brief <span class="font-normal text-slate-500">(optional layout, section &amp; tone guidance)</span>
                        </label>
                        <textarea
                            id="design_brief"
                            name="design_brief"
                            rows="2"
                            maxlength="500"
                            placeholder="e.g. Dark editorial layout with split hero, featured pricing comparison table, FAQ accordion, and calm technical tone. Verified facts only."
                            class="mt-1.5 block w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white placeholder:text-slate-500 focus:border-indigo-400 focus:outline-none"
                        >{{ old('design_brief', $designBrief) }}</textarea>
                    </div>
                </form>

                {{-- Responsive Viewport Toggles --}}
                <div class="flex shrink-0 items-center gap-2 lg:pt-1" role="group" aria-label="Preview viewport mode">
                    <span class="mr-1 text-xs text-slate-400">Preview:</span>
                    <button
                        type="button"
                        data-viewport-mode="desktop"
                        aria-pressed="true"
                        class="rounded-lg bg-indigo-500 px-3 py-1.5 text-xs font-medium text-white transition"
                    >
                        Desktop
                    </button>
                    <button
                        type="button"
                        data-viewport-mode="tablet"
                        aria-pressed="false"
                        class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-slate-300 ring-1 ring-slate-700 transition hover:text-white"
                    >
                        Tablet
                    </button>
                    <button
                        type="button"
                        data-viewport-mode="mobile"
                        aria-pressed="false"
                        class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-slate-300 ring-1 ring-slate-700 transition hover:text-white"
                    >
                        Mobile
                    </button>
                </div>
            </div>
        </div>

        {{-- Approved Public Media Controls --}}
        <section class="mb-6 rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 pb-3">
                <div>
                    <h2 class="text-sm font-semibold text-white">Approved Website Media</h2>
                    <p class="mt-0.5 text-xs text-slate-400">
                        Only explicitly owner-approved image sources can appear on generated drafts or published websites. Private PDFs remain private.
                    </p>
                </div>
                <span class="rounded-full border border-slate-700 bg-slate-950 px-2.5 py-0.5 text-[11px] text-slate-300">
                    {{ $approvedMediaList->count() }} approved
                </span>
            </div>

            @if ($imageSources->isEmpty())
                <p class="mt-3 text-xs text-slate-400">
                    No image sources uploaded yet. Upload JPG, PNG, or WEBP photos in <a href="{{ route('businesses.sources.index', $business) }}" class="text-indigo-300 underline">Business Sources</a> to approve them for your site.
                </p>
            @else
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($imageSources as $imageSource)
                        @php
                            $approvedRecord = $approvedMediaBySource->get($imageSource->id);
                        @endphp
                        <div class="flex flex-col justify-between gap-3 rounded-xl border border-slate-800 bg-slate-950/70 p-3.5">
                            <div class="flex items-start gap-3">
                                <img
                                    src="{{ route('businesses.website.media', [$business, $imageSource]) }}"
                                    alt="{{ $approvedRecord?->alt_text ?: $imageSource->original_name }}"
                                    class="h-14 w-14 shrink-0 rounded-lg border border-slate-800 object-cover"
                                >
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-medium text-white">
                                        {{ $imageSource->original_name ?: ('Photo #'.$imageSource->id) }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-slate-400">
                                        {{ $approvedRecord ? 'Approved for public site' : 'Private source only' }}
                                    </p>
                                </div>
                            </div>

                            @if ($approvedRecord)
                                <form
                                    action="{{ route('businesses.website.media.revoke', [$business, $approvedRecord]) }}"
                                    method="POST"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="w-full rounded-lg border border-rose-500/30 bg-rose-500/10 px-3 py-1.5 text-xs font-medium text-rose-200 transition hover:bg-rose-500/20"
                                    >
                                        Revoke Public Media
                                    </button>
                                </form>
                            @else
                                <form
                                    action="{{ route('businesses.website.media.approve', [$business, $imageSource]) }}"
                                    method="POST"
                                    class="space-y-2"
                                >
                                    @csrf
                                    <input
                                        type="text"
                                        name="alt_text"
                                        maxlength="255"
                                        placeholder="Alt description (optional)"
                                        class="block w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white placeholder:text-slate-500"
                                    >
                                    <button
                                        type="submit"
                                        class="w-full rounded-lg border border-emerald-500/30 bg-emerald-500/15 px-3 py-1.5 text-xs font-semibold text-emerald-200 transition hover:bg-emerald-500/25"
                                    >
                                        Approve for Website
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($website !== null)
            {{-- Owner Publishing Controls --}}
            <section class="mb-6 rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-semibold text-white">Public Website Publishing</h2>
                            <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $website->isPublished() ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300' : 'border-slate-700 bg-slate-800 text-slate-300' }}">
                                Status: {{ ucfirst($website->status) }}
                            </span>
                            @if ($website->published_version > 0)
                                <span class="text-xs text-slate-400">Snapshot v{{ $website->published_version }}</span>
                            @endif
                        </div>

                        <p class="text-xs text-slate-400">
                            @if ($website->isPublished() && $website->published_at)
                                Published on {{ $website->published_at->toDayDateTimeString() }} UTC. Draft edits remain private until you republish.
                            @elseif ($website->isUnpublished() && $website->last_unpublished_at)
                                Unpublished on {{ $website->last_unpublished_at->toDayDateTimeString() }} UTC. Public URL is inactive; draft sections are preserved.
                            @else
                                Website is currently a private draft. Publishing validates all facts and freezes a safe public snapshot.
                            @endif
                        </p>

                        @if ($website->isPublished())
                            @php
                                $publicUrl = route('sites.show', $website->slug);
                            @endphp
                            <div class="mt-2 flex flex-wrap items-center gap-2 pt-1">
                                <span class="rounded-lg border border-emerald-500/30 bg-slate-950 px-3 py-1.5 font-mono text-xs text-emerald-300">
                                    {{ $publicUrl }}
                                </span>
                                <button
                                    type="button"
                                    data-copy-url="{{ $publicUrl }}"
                                    class="rounded-lg border border-slate-700 bg-slate-800 px-3 py-1.5 text-xs font-medium text-slate-200 transition hover:bg-slate-700"
                                >
                                    Copy Public URL
                                </button>
                                <a
                                    href="{{ $publicUrl }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="rounded-lg border border-emerald-500/30 bg-emerald-500/15 px-3 py-1.5 text-xs font-semibold text-emerald-200 transition hover:bg-emerald-500/25"
                                >
                                    Open Public Site &nearr;
                                </a>
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <form
                            action="{{ route('businesses.website.publish', $business) }}"
                            method="POST"
                            onsubmit="return confirm('Publish verified website snapshot to the public route?');"
                            class="flex flex-wrap items-center gap-2"
                        >
                            @csrf
                            <label for="publish-slug" class="sr-only">Public Slug</label>
                            <input
                                id="publish-slug"
                                name="slug"
                                type="text"
                                maxlength="100"
                                value="{{ old('slug', $website->slug) }}"
                                placeholder="public-url-slug"
                                class="rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-xs text-white placeholder:text-slate-500 focus:border-emerald-400 focus:outline-none"
                            >
                            <button
                                type="submit"
                                class="inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-emerald-600/20 transition hover:bg-emerald-500"
                            >
                                {{ $website->isPublished() ? 'Republish Updates' : 'Publish Website' }}
                            </button>
                        </form>

                        @if ($website->isPublished())
                            <form
                                action="{{ route('businesses.website.unpublish', $business) }}"
                                method="POST"
                                onsubmit="return confirm('Take this public website offline immediately? Your draft will be preserved.');"
                            >
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex items-center rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-2 text-xs font-semibold text-rose-200 transition hover:bg-rose-500/20 hover:text-white"
                                >
                                    Unpublish Website
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- Live Website Preview Frame --}}
        @if ($website === null)
            <div class="rounded-2xl border border-dashed border-slate-700 bg-slate-900/40 px-6 py-16 text-center">
                <p class="text-lg font-semibold text-white">No draft website generated yet</p>
                <p class="mx-auto mt-2 max-w-xl text-sm text-slate-400">
                    Choose a visual theme above and click <strong class="text-slate-200">Generate Draft Website with AI</strong>. Only verified and owner-confirmed facts will be used for factual claims.
                </p>
            </div>
        @else
            <div class="mb-10 flex justify-center">
                <div data-preview-viewport class="@container w-full max-w-full transition-all duration-300">
                    @include('website.partials.renderer', [
                        'website' => $website,
                        'visibleSections' => $visibleSections,
                        'themeTokens' => $themeTokens,
                        'layoutRegistry' => $layoutRegistry,
                        'navigation' => $navigation,
                        'payloadValidator' => $payloadValidator,
                    ])
                </div>
            </div>

            {{-- Section Editor & Individual Regeneration Panel --}}
            <section class="rounded-2xl border border-slate-800 bg-slate-900/70 p-6">
                <div class="border-b border-slate-800 pb-4">
                    <h2 class="text-base font-semibold text-white">Section Controls, Manual Editing &amp; Regeneration</h2>
                    <p class="mt-1 text-xs text-slate-400">
                        Edit individual sections manually or regenerate a single section without overwriting the rest of your website.
                    </p>
                </div>

                <div class="mt-5 space-y-5">
                    @foreach ($allSections as $section)
                        <article class="rounded-2xl border border-slate-800 bg-slate-950/70 p-5">
                            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-md bg-slate-800 px-2.5 py-0.5 text-xs font-semibold text-white">
                                        #{{ $section->display_order }} &middot; {{ $section->typeLabel() }}
                                    </span>
                                    <span class="rounded-full border border-indigo-500/30 bg-indigo-500/10 px-2.5 py-0.5 text-[11px] text-indigo-200">
                                        {{ $layoutRegistry->resolveVariant($section->section_type, $section->layout_variant) }}
                                    </span>
                                    <span class="rounded-full border border-slate-700 bg-slate-900 px-2.5 py-0.5 text-[11px] text-slate-300">
                                        {{ $section->statusLabel() }}
                                    </span>
                                    <span class="rounded-full border px-2.5 py-0.5 text-[11px] {{ $section->is_visible ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300' : 'border-slate-700 bg-slate-800 text-slate-400' }}">
                                        {{ $section->is_visible ? 'Visible' : 'Hidden' }}
                                    </span>
                                </div>
                            </div>

                            <div class="grid gap-5 lg:grid-cols-3">
                                {{-- Manual Edit Form --}}
                                <form
                                    action="{{ route('businesses.website.sections.update', [$business, $section]) }}"
                                    method="POST"
                                    class="space-y-3 lg:col-span-2"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="heading-{{ $section->id }}" class="block text-xs font-medium text-slate-300">Heading</label>
                                            <input
                                                id="heading-{{ $section->id }}"
                                                name="heading"
                                                type="text"
                                                maxlength="255"
                                                value="{{ $section->heading }}"
                                                class="mt-1 block w-full rounded-xl border border-slate-700 bg-slate-900 px-3 py-2 text-xs text-white focus:border-indigo-400 focus:outline-none"
                                            >
                                        </div>

                                        <div>
                                            <label for="subheading-{{ $section->id }}" class="block text-xs font-medium text-slate-300">Subheading</label>
                                            <input
                                                id="subheading-{{ $section->id }}"
                                                name="subheading"
                                                type="text"
                                                maxlength="500"
                                                value="{{ $section->subheading }}"
                                                class="mt-1 block w-full rounded-xl border border-slate-700 bg-slate-900 px-3 py-2 text-xs text-white focus:border-indigo-400 focus:outline-none"
                                            >
                                        </div>
                                    </div>

                                    <div>
                                        <label for="body-{{ $section->id }}" class="block text-xs font-medium text-slate-300">Body Content</label>
                                        <textarea
                                            id="body-{{ $section->id }}"
                                            name="body_content"
                                            rows="3"
                                            maxlength="4000"
                                            class="mt-1 block w-full rounded-xl border border-slate-700 bg-slate-900 px-3 py-2 text-xs text-white focus:border-indigo-400 focus:outline-none"
                                        >{{ $section->body_content }}</textarea>
                                    </div>

                                    @php
                                        $sectionVariants = $layoutRegistry->variantsForType($section->section_type);
                                        $activeVariant = $layoutRegistry->resolveVariant($section->section_type, $section->layout_variant);
                                        $secStyle = is_array($section->style_config) ? $section->style_config : [];
                                        $secContent = is_array($section->content_data) ? $section->content_data : [];
                                        $secCtaLabel = $secContent['cta_label'] ?? $secContent['cta_text'] ?? '';
                                        $secCtaUrl = $secContent['cta_url'] ?? $secContent['cta_link'] ?? '';
                                        $secImage = $secContent['image'] ?? null;
                                    @endphp

                                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                        <div>
                                            <label for="variant-{{ $section->id }}" class="block text-[11px] font-medium text-slate-400">Layout Variant</label>
                                            <select
                                                id="variant-{{ $section->id }}"
                                                name="layout_variant"
                                                class="mt-1 block w-full rounded-xl border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white"
                                            >
                                                @foreach ($sectionVariants as $varKey)
                                                    <option value="{{ $varKey }}" @selected($activeVariant === $varKey)>{{ str_replace('_', ' ', ucfirst($varKey)) }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div>
                                            <label for="spacing-{{ $section->id }}" class="block text-[11px] font-medium text-slate-400">Spacing</label>
                                            <select
                                                id="spacing-{{ $section->id }}"
                                                name="style_config[spacing]"
                                                class="mt-1 block w-full rounded-xl border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white"
                                            >
                                                @foreach (\App\Modules\Website\Services\SectionLayoutRegistry::ALLOWED_SPACINGS as $sp)
                                                    <option value="{{ $sp }}" @selected(($secStyle['spacing'] ?? 'normal') === $sp)>{{ ucfirst($sp) }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div>
                                            <label for="alignment-{{ $section->id }}" class="block text-[11px] font-medium text-slate-400">Alignment</label>
                                            <select
                                                id="alignment-{{ $section->id }}"
                                                name="style_config[alignment]"
                                                class="mt-1 block w-full rounded-xl border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white"
                                            >
                                                @foreach (\App\Modules\Website\Services\SectionLayoutRegistry::ALLOWED_ALIGNMENTS as $al)
                                                    <option value="{{ $al }}" @selected(($secStyle['alignment'] ?? 'left') === $al)>{{ ucfirst($al) }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div>
                                            <label for="surface-{{ $section->id }}" class="block text-[11px] font-medium text-slate-400">Surface</label>
                                            <select
                                                id="surface-{{ $section->id }}"
                                                name="style_config[surface]"
                                                class="mt-1 block w-full rounded-xl border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white"
                                            >
                                                @foreach (\App\Modules\Website\Services\SectionLayoutRegistry::ALLOWED_SURFACES as $sf)
                                                    <option value="{{ $sf }}" @selected(($secStyle['surface'] ?? 'default') === $sf)>{{ ucfirst($sf) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="grid gap-3 sm:grid-cols-3">
                                        <div>
                                            <label for="cta-label-{{ $section->id }}" class="block text-[11px] font-medium text-slate-400">CTA Label</label>
                                            <input
                                                id="cta-label-{{ $section->id }}"
                                                name="cta_label"
                                                type="text"
                                                maxlength="80"
                                                value="{{ $secCtaLabel }}"
                                                class="mt-1 block w-full rounded-xl border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white"
                                            >
                                        </div>

                                        <div>
                                            <label for="cta-url-{{ $section->id }}" class="block text-[11px] font-medium text-slate-400">CTA Link</label>
                                            <input
                                                id="cta-url-{{ $section->id }}"
                                                name="cta_url"
                                                type="text"
                                                maxlength="500"
                                                value="{{ $secCtaUrl }}"
                                                placeholder="#section-contact"
                                                class="mt-1 block w-full rounded-xl border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white placeholder:text-slate-500"
                                            >
                                        </div>

                                        <div>
                                            <label for="media-{{ $section->id }}" class="block text-[11px] font-medium text-slate-400">Approved Image</label>
                                            <select
                                                id="media-{{ $section->id }}"
                                                name="image_media_id"
                                                class="mt-1 block w-full rounded-xl border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white"
                                            >
                                                <option value="">None</option>
                                                @foreach ($approvedMediaList as $mediaOption)
                                                    @php
                                                        $optUrl = route('businesses.website.approved-media', [$business, $mediaOption], false);
                                                    @endphp
                                                    <option value="{{ $mediaOption->id }}" @selected($secImage === $optUrl)>
                                                        {{ $mediaOption->alt_text ?: ('Media #'.$mediaOption->id) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-4">
                                        <label class="inline-flex items-center gap-2 text-xs text-slate-300">
                                            <input type="hidden" name="is_visible" value="0">
                                            <input
                                                type="checkbox"
                                                name="is_visible"
                                                value="1"
                                                @checked($section->is_visible)
                                                class="rounded border-slate-700 bg-slate-900 text-indigo-500"
                                            >
                                            Visible in preview
                                        </label>

                                        <div class="flex items-center gap-2">
                                            <label for="order-{{ $section->id }}" class="text-xs text-slate-400">Order:</label>
                                            <input
                                                id="order-{{ $section->id }}"
                                                name="display_order"
                                                type="number"
                                                min="0"
                                                max="100"
                                                value="{{ $section->display_order }}"
                                                class="w-16 rounded-lg border border-slate-700 bg-slate-900 px-2 py-1 text-xs text-white"
                                            >
                                        </div>

                                        <button
                                            type="submit"
                                            class="inline-flex items-center rounded-xl border border-slate-700 bg-slate-800 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-700"
                                        >
                                            Save Manual Edits
                                        </button>
                                    </div>
                                </form>

                                {{-- Individual AI Section Regeneration Form --}}
                                <form
                                    action="{{ route('businesses.website.sections.regenerate', [$business, $section]) }}"
                                    method="POST"
                                    data-loading-form
                                    class="flex flex-col justify-between space-y-3 rounded-xl border border-slate-800 bg-slate-900/60 p-4"
                                >
                                    @csrf
                                    <div>
                                        <p class="text-xs font-semibold text-indigo-300">AI Section Regeneration</p>
                                        <p class="mt-1 text-[11px] text-slate-400">
                                            Regenerate only this section using verified facts. Previous content is preserved if generation fails.
                                        </p>
                                        <label for="guidance-{{ $section->id }}" class="mt-3 block text-xs font-medium text-slate-300">
                                            Optional Guidance
                                        </label>
                                        <input
                                            id="guidance-{{ $section->id }}"
                                            name="guidance"
                                            type="text"
                                            maxlength="300"
                                            placeholder="e.g. Shorter tone, highlight morning hours"
                                            class="mt-1 block w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white placeholder:text-slate-500 focus:border-indigo-400 focus:outline-none"
                                        >
                                    </div>

                                    <button
                                        type="submit"
                                        class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-500/20 px-4 py-2 text-xs font-semibold text-indigo-100 ring-1 ring-indigo-400/40 transition hover:bg-indigo-500/30 disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        <span data-label-default>Regenerate This Section</span>
                                        <span data-label-loading class="hidden items-center gap-2">Regenerating...</span>
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
