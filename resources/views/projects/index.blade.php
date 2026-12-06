@extends('layouts.app')

@section('title', 'My Projects — AI Builds My Website')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        <div class="flex flex-col gap-5 border-b border-white/[0.08] pb-8 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-medium uppercase tracking-[0.2em] text-amber-200/80">
                    Saved Workspaces
                </p>
                <h1
                    class="mt-2 text-3xl font-medium tracking-tight text-[#F7F4EC] sm:text-4xl"
                    style="font-family: var(--font-display-serif);"
                >
                    My Projects
                </h1>
                <p class="mt-2 max-w-xl text-sm text-stone-400">
                    Continue building sources, verifying facts, customising visual identity, or publishing any saved business website.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-[#F5F2EB] px-4 py-2.5 text-xs font-semibold text-[#0B0D12] transition hover:bg-white"
                >
                    + Create my website
                </a>
                <a
                    href="{{ route('businesses.create') }}"
                    class="inline-flex items-center rounded-xl border border-white/15 bg-white/[0.04] px-4 py-2.5 text-xs font-medium text-stone-200 transition hover:border-white/30 hover:bg-white/[0.08]"
                >
                    Detailed onboarding form
                </a>
            </div>
        </div>

        @if ($projects->isEmpty())
            <div class="mt-12 rounded-2xl border border-dashed border-white/15 bg-[#11141C] px-6 py-16 text-center sm:px-12">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">
                    Empty Workspace
                </p>
                <h2
                    class="mt-3 text-2xl font-medium text-[#F7F4EC]"
                    style="font-family: var(--font-display-serif);"
                >
                    No saved projects yet
                </h2>
                <p class="mx-auto mt-3 max-w-md text-sm leading-relaxed text-stone-400">
                    Start with your business name and city. Each new website preserves its own sources, verified facts, visual style, and published snapshot.
                </p>
                <div class="mt-7 flex justify-center gap-3">
                    <a
                        href="{{ route('home') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#F5F2EB] px-5 py-3 text-sm font-semibold text-[#0B0D12] transition hover:bg-white"
                    >
                        Create my website &rarr;
                    </a>
                </div>
            </div>
        @else
            <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($projects as $project)
                    @php
                        $website = $project->website;
                        $location = $project->locationLabel();
                        $lastUpdated = $website?->updated_at ?? $project->updated_at;
                        $generationLabel = $website
                            ? ucfirst($website->generation_status)
                            : 'Not started';
                        $publicationLabel = match (true) {
                            $website === null => 'Not generated',
                            $website->isPublished() => 'Published'.($website->published_version > 0 ? ' · v'.$website->published_version : ''),
                            $website->isUnpublished() => 'Unpublished',
                            default => 'Draft · Unpublished',
                        };
                        $publicationTone = match (true) {
                            $website === null => 'border-white/10 bg-white/[0.03] text-stone-400',
                            $website->isPublished() => 'border-emerald-500/35 bg-emerald-500/10 text-emerald-300',
                            $website->isUnpublished() => 'border-stone-600/50 bg-stone-800/70 text-stone-300',
                            default => 'border-amber-400/30 bg-amber-400/10 text-amber-200',
                        };
                        $primaryUrl = $website !== null
                            ? route('businesses.website.preview', $project)
                            : route('businesses.sources.index', $project);
                        $primaryLabel = $website !== null
                            ? 'Open Website Editor'
                            : 'Continue Onboarding & Sources';
                    @endphp

                    <article class="group flex flex-col justify-between rounded-2xl border border-white/[0.1] bg-[#12161F] p-6 transition hover:border-white/25">
                        <div>
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $publicationTone }}">
                                    {{ $publicationLabel }}
                                </span>
                                <span class="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-0.5 text-[11px] text-stone-300">
                                    AI Draft: {{ $generationLabel }}
                                </span>
                            </div>

                            <h2 class="mt-4 text-xl font-medium tracking-tight text-white">
                                {{ $project->name }}
                            </h2>

                            <p class="mt-1 text-xs text-stone-400">
                                {{ $location ?: 'Location not set' }}
                                @if ($project->category)
                                    <span class="mx-1.5 text-stone-600">&middot;</span>
                                    <span class="text-stone-300">{{ $project->category }}</span>
                                @endif
                            </p>

                            @if ($lastUpdated)
                                <p class="mt-3 text-[11px] text-stone-500">
                                    Last updated {{ $lastUpdated->diffForHumans() }} ({{ $lastUpdated->format('M j, Y · H:i') }})
                                </p>
                            @endif
                        </div>

                        <div class="mt-6 space-y-3 border-t border-white/[0.08] pt-4">
                            <a
                                href="{{ $primaryUrl }}"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#F5F2EB] px-4 py-2.5 text-xs font-semibold text-[#0B0D12] transition hover:bg-white"
                            >
                                <span>{{ $primaryLabel }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>

                            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                <div class="flex flex-wrap items-center gap-3 text-stone-400">
                                    <a href="{{ route('businesses.sources.index', $project) }}" class="transition hover:text-stone-100">
                                        Sources
                                    </a>
                                    <a href="{{ route('businesses.verification.index', $project) }}" class="transition hover:text-stone-100">
                                        Verification
                                    </a>
                                    <a href="{{ route('businesses.website.preview', $project) }}" class="transition hover:text-stone-100">
                                        Studio
                                    </a>
                                </div>

                                @if ($website && $website->isPublished() && $website->slug)
                                    <a
                                        href="{{ route('sites.show', $website->slug) }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="font-medium text-emerald-300 transition hover:text-emerald-200"
                                    >
                                        Live Site &nearr;
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
