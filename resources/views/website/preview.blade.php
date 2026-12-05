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
        <div class="mb-6 flex flex-col gap-4 rounded-2xl border border-slate-800 bg-slate-900/70 p-4 lg:flex-row lg:items-center lg:justify-between">
            <form
                action="{{ route('businesses.website.generate', $business) }}"
                method="POST"
                data-loading-form
                class="flex flex-wrap items-center gap-3"
            >
                @csrf
                <label for="theme" class="text-xs font-medium text-slate-300">Theme:</label>
                <select
                    id="theme"
                    name="theme"
                    class="rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white focus:border-indigo-400 focus:outline-none"
                >
                    @foreach ($themes as $key => $theme)
                        <option value="{{ $key }}" @selected($activeThemeKey === $key)>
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
            </form>

            {{-- Responsive Viewport Toggles --}}
            <div class="flex items-center gap-2" role="group" aria-label="Preview viewport mode">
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
                <div data-preview-viewport class="w-full max-w-full transition-all duration-300">
                    @include('website.partials.renderer', [
                        'website' => $website,
                        'visibleSections' => $visibleSections,
                        'themeTokens' => $themeTokens,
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
