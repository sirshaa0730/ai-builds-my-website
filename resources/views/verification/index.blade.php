@extends('layouts.app')

@section('title', "Verification — {$business->name}")

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <div class="mb-8 flex flex-col gap-4 border-b border-slate-800 pb-6 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-indigo-400">
                    Onboarding &middot; Step 3 &middot; Evidence &amp; Fact Verification
                </p>
                <h1 class="mt-1.5 text-2xl font-semibold tracking-tight text-white sm:text-3xl">
                    {{ $business->name }}
                </h1>
                <p class="mt-1.5 text-sm text-slate-400">
                    {{ $business->city }}, {{ $business->country }}
                    <span class="mx-2 text-slate-600">&middot;</span>
                    AI-extracted and source-supported facts are <strong class="text-slate-200">not</strong> owner-confirmed until you review them.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a
                    href="{{ route('businesses.sources.index', $business) }}"
                    class="inline-flex items-center rounded-xl border border-slate-700 bg-slate-900 px-4 py-2 text-xs font-medium text-slate-300 transition hover:border-slate-600 hover:text-white"
                >
                    &larr; Manage Sources
                </a>

                <form action="{{ route('businesses.verification.extract', $business) }}" method="POST" data-loading-form>
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-indigo-500/20 transition hover:bg-indigo-400 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <span data-label-default>Run AI Fact Extraction &amp; Verification</span>
                        <span data-label-loading class="hidden items-center gap-2">Analyzing Sources...</span>
                    </button>
                </form>

                <a
                    href="{{ route('businesses.website.preview', $business) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-400/40 bg-indigo-500/15 px-4 py-2 text-xs font-semibold text-indigo-100 transition hover:bg-indigo-500/25 hover:text-white"
                >
                    Website Preview &rarr;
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
                <p class="font-semibold text-rose-200">Verification could not complete:</p>
                <ul class="mt-2 list-disc space-y-1 pl-4 text-xs text-rose-200/90">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Summary Metrics --}}
        <div class="mb-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Total Facts</p>
                <p class="mt-2 text-2xl font-semibold text-white">{{ $summary['total_facts'] }}</p>
            </div>
            <div class="rounded-2xl border border-cyan-500/20 bg-cyan-500/5 p-4">
                <p class="text-[11px] font-medium uppercase tracking-wider text-cyan-300">Source Supported</p>
                <p class="mt-2 text-2xl font-semibold text-cyan-200">{{ $summary['supported_facts'] }}</p>
            </div>
            <div class="rounded-2xl border border-amber-500/20 bg-amber-500/5 p-4">
                <p class="text-[11px] font-medium uppercase tracking-wider text-amber-300">Conflicting</p>
                <p class="mt-2 text-2xl font-semibold text-amber-200">{{ $summary['conflicting_facts'] }}</p>
            </div>
            <div class="rounded-2xl border border-indigo-500/20 bg-indigo-500/5 p-4">
                <p class="text-[11px] font-medium uppercase tracking-wider text-indigo-300">Unverified</p>
                <p class="mt-2 text-2xl font-semibold text-indigo-200">{{ $summary['unverified_facts'] }}</p>
            </div>
            <div class="rounded-2xl border border-slate-700 bg-slate-900/70 p-4">
                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Missing Fields</p>
                <p class="mt-2 text-2xl font-semibold text-white">{{ $summary['missing_count'] }}</p>
            </div>
            <div class="rounded-2xl border border-purple-500/20 bg-purple-500/5 p-4">
                <p class="text-[11px] font-medium uppercase tracking-wider text-purple-300">Pending Clarifications</p>
                <p class="mt-2 text-2xl font-semibold text-purple-200">{{ $summary['pending_clarifications'] }}</p>
            </div>
        </div>

        {{-- Missing Information & Potential Duplicates Banner --}}
        @if (count($missingFields) > 0 || count($duplicates) > 0)
            <div class="mb-8 grid gap-6 lg:grid-cols-2">
                @if (count($missingFields) > 0)
                    <section class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
                        <h2 class="text-sm font-semibold text-white">Missing Information</h2>
                        <p class="mt-1 text-xs text-slate-400">
                            These essential website fields have not yet been established from your business profile or sources:
                        </p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($missingFields as $field)
                                <span class="rounded-full border border-slate-700 bg-slate-950 px-3 py-1 text-xs text-slate-300">
                                    {{ ucfirst(str_replace('_', ' ', $field)) }}
                                </span>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if (count($duplicates) > 0)
                    <section class="rounded-2xl border border-amber-500/30 bg-amber-500/5 p-5">
                        <h2 class="text-sm font-semibold text-amber-200">Potential Duplicate Businesses (Not Merged)</h2>
                        <p class="mt-1 text-xs text-amber-100/80">
                            Records are never merged automatically. Review and answer the clarification question below.
                        </p>
                        <ul class="mt-3 space-y-2 text-xs">
                            @foreach ($duplicates as $duplicate)
                                <li class="rounded-xl border border-amber-500/20 bg-slate-950/60 p-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-white">{{ $duplicate['business']->name }}</span>
                                        <span class="rounded-full border border-amber-500/30 bg-amber-500/10 px-2 py-0.5 text-[11px] font-medium text-amber-300">
                                            {{ $duplicate['classification'] === 'confirmed_duplicate' ? 'Confirmed Duplicate' : 'Potential Duplicate' }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-slate-400">
                                        {{ $duplicate['business']->city }}, {{ $duplicate['business']->country }}
                                        &middot; {{ $duplicate['reason'] }}
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        @endif

        {{-- Clarification Questions --}}
        <section class="mb-8 rounded-2xl border border-slate-800 bg-slate-900/70 p-6">
            <div class="border-b border-slate-800 pb-4">
                <h2 class="text-base font-semibold text-white">Clarification Questions</h2>
                <p class="mt-1 text-xs text-slate-400">
                    Resolve conflicts, supply missing details, or clarify potential duplicates. Original source evidence is always preserved.
                </p>
            </div>

            @if ($clarifications->isEmpty())
                <p class="py-8 text-center text-sm text-slate-400">
                    No clarification questions right now. Run verification after processing sources to detect gaps or conflicts.
                </p>
            @else
                <div class="mt-5 space-y-4">
                    @foreach ($clarifications as $question)
                        @php
                            $isPending = $question->status === 'pending';
                            $qBadge = $isPending
                                ? 'border-purple-500/30 bg-purple-500/10 text-purple-300'
                                : 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300';
                        @endphp
                        <article class="rounded-2xl border border-slate-800 bg-slate-950/60 p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-md bg-slate-800 px-2.5 py-0.5 text-xs font-medium text-slate-200">
                                        {{ ucfirst(str_replace('_', ' ', $question->question_type)) }}
                                    </span>
                                    <span class="rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $qBadge }}">
                                        {{ $isPending ? 'Pending Clarification' : 'Answered' }}
                                    </span>
                                </div>
                                @if ($question->field_name)
                                    <span class="font-mono text-xs text-slate-500">{{ $question->field_name }}</span>
                                @endif
                            </div>

                            <p class="mt-3 text-sm font-medium text-white">{{ $question->question_text }}</p>

                            @if ($isPending && $question->question_type === 'identity_ambiguity' && $question->source)
                                <div class="mt-3 flex flex-wrap items-center gap-3 rounded-xl border border-slate-800 bg-slate-900/70 p-3 text-xs">
                                    @if ($question->source->source_url)
                                        <a
                                            href="{{ $question->source->source_url }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-indigo-300 underline"
                                        >
                                            Inspect Source Link &nearr;
                                        </a>
                                    @endif
                                    <form action="{{ route('businesses.research.sources.identity', [$business, $question->source]) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="decision" value="confirm">
                                        <button type="submit" class="rounded-lg border border-emerald-500/30 bg-emerald-500/15 px-3 py-1.5 font-semibold text-emerald-200 hover:bg-emerald-500/25">
                                            Confirm This Business
                                        </button>
                                    </form>
                                    <form action="{{ route('businesses.research.sources.identity', [$business, $question->source]) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="decision" value="reject">
                                        <button type="submit" class="rounded-lg border border-amber-500/30 bg-amber-500/10 px-3 py-1.5 font-medium text-amber-200 hover:bg-amber-500/20">
                                            Not Our Business
                                        </button>
                                    </form>
                                </div>
                            @elseif ($isPending)
                                <form
                                    action="{{ route('businesses.verification.clarifications.answer', [$business, $question]) }}"
                                    method="POST"
                                    class="mt-4 space-y-3"
                                >
                                    @csrf

                                    @if ($question->facts->isNotEmpty())
                                        <div class="space-y-2">
                                            <p class="text-xs font-medium text-slate-300">Select the accurate value (optional):</p>
                                            @foreach ($question->facts as $candidateFact)
                                                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-slate-800 bg-slate-900/60 p-3 text-xs hover:border-slate-700">
                                                    <input
                                                        type="radio"
                                                        name="selected_fact_id"
                                                        value="{{ $candidateFact->id }}"
                                                        class="mt-0.5 text-indigo-500 focus:ring-indigo-500"
                                                    >
                                                    <span class="text-slate-200">
                                                        <strong>{{ $candidateFact->extracted_value }}</strong>
                                                        <span class="ml-1 text-slate-400">({{ $candidateFact->statusLabel() }})</span>
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div>
                                        <label for="answer-{{ $question->id }}" class="block text-xs font-medium text-slate-300">
                                            Owner Answer / Resolution Note <span class="text-rose-400">*</span>
                                        </label>
                                        <textarea
                                            id="answer-{{ $question->id }}"
                                            name="owner_answer"
                                            rows="2"
                                            required
                                            placeholder="Enter your clarification or explain which value is current..."
                                            class="mt-1.5 block w-full rounded-xl border border-slate-700/80 bg-slate-900 px-3 py-2 text-xs text-white placeholder:text-slate-500 focus:border-indigo-400 focus:outline-none"
                                        ></textarea>
                                    </div>

                                    <button
                                        type="submit"
                                        class="inline-flex items-center rounded-xl bg-indigo-500 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-400"
                                    >
                                        Submit Clarification
                                    </button>
                                </form>
                            @else
                                <div class="mt-3 rounded-xl border border-emerald-500/20 bg-emerald-500/5 p-3 text-xs text-emerald-100">
                                    <p class="font-semibold text-emerald-300">Owner Resolution</p>
                                    <p class="mt-1">{{ $question->owner_answer }}</p>
                                    @if ($question->selectedFact)
                                        <p class="mt-1 text-emerald-200/80">
                                            Confirmed value: <strong>{{ $question->selectedFact->extracted_value }}</strong>
                                        </p>
                                    @endif
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Extracted Facts & Provenance --}}
        <section class="rounded-2xl border border-slate-800 bg-slate-900/70 p-6">
            <div class="border-b border-slate-800 pb-4">
                <h2 class="text-base font-semibold text-white">Extracted Facts &amp; Supporting Evidence</h2>
                <p class="mt-1 text-xs text-slate-400">
                    Every extracted fact retains its originating source, verbatim excerpt, extraction method, and verification state.
                </p>
            </div>

            @if ($facts->isEmpty())
                <p class="py-10 text-center text-sm text-slate-400">
                    No facts have been extracted yet. Upload or register a processed text source and run AI Fact Extraction above.
                </p>
            @else
                <div class="mt-5 space-y-4">
                    @foreach ($facts as $fact)
                        @php
                            $statusBadge = match ($fact->verification_status) {
                                'owner_confirmed' => 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300',
                                'source_supported' => 'border-cyan-500/30 bg-cyan-500/10 text-cyan-300',
                                'conflicting' => 'border-amber-500/30 bg-amber-500/10 text-amber-300',
                                'rejected' => 'border-rose-500/30 bg-rose-500/10 text-rose-300',
                                default => 'border-indigo-500/30 bg-indigo-500/10 text-indigo-300',
                            };
                        @endphp
                        <article class="rounded-2xl border border-slate-800 bg-slate-950/60 p-5">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                <div class="min-w-0 flex-1 space-y-2.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-md bg-slate-800 px-2.5 py-0.5 text-xs font-medium text-slate-200">
                                            {{ $fact->fieldLabel() }}
                                        </span>
                                        @if ($fact->item_key)
                                            <span class="rounded-md border border-slate-700 bg-slate-900 px-2 py-0.5 text-xs text-slate-300">
                                                Item: {{ $fact->item_key }}
                                            </span>
                                        @endif
                                        <span class="rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $statusBadge }}">
                                            {{ $fact->statusLabel() }}
                                        </span>
                                        @if ($fact->is_uncertain)
                                            <span class="rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-0.5 text-[11px] text-amber-200">
                                                Uncertain Interpretation
                                            </span>
                                        @endif
                                        @if ($fact->confidence_score !== null)
                                            <span class="text-[11px] text-slate-500" title="AI confidence is an indicator only, not proof of correctness">
                                                AI confidence: {{ number_format($fact->confidence_score * 100, 0) }}% (unverified indicator)
                                            </span>
                                        @endif
                                    </div>

                                    <p class="text-base font-semibold text-white">
                                        {{ $fact->extracted_value }}
                                    </p>

                                    @if ($fact->owner_resolution_note)
                                        <p class="text-xs text-slate-300">
                                            <span class="font-medium text-slate-400">Owner Note:</span> {{ $fact->owner_resolution_note }}
                                        </p>
                                    @endif

                                    <div class="space-y-2 pt-1">
                                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                                            Supporting Evidence ({{ $fact->evidences->count() }})
                                        </p>
                                        @foreach ($fact->evidences as $evidence)
                                            <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3 text-xs">
                                                <div class="flex flex-wrap items-center justify-between gap-2 text-slate-400">
                                                    <span class="font-medium text-slate-200">
                                                        Source #{{ $evidence->business_source_id }}:
                                                        @if ($evidence->source?->source_url)
                                                            <a href="{{ $evidence->source->source_url }}" target="_blank" rel="noopener noreferrer" class="text-indigo-300 underline decoration-indigo-500/40 underline-offset-2">
                                                                {{ $evidence->source->page_title ?: $evidence->source->source_url }}
                                                            </a>
                                                        @else
                                                            {{ $evidence->source?->original_name ?? 'Unknown source' }}
                                                        @endif
                                                        @if ($evidence->source?->discovery_provider)
                                                            <span class="ml-1 rounded bg-slate-800 px-1.5 py-0.5 text-[10px] text-slate-300">{{ $evidence->source->discovery_provider }}</span>
                                                        @endif
                                                    </span>
                                                    <span class="font-mono text-[11px]">
                                                        {{ $evidence->extraction_method }} &middot; {{ $evidence->created_at?->toDateTimeString() }}
                                                    </span>
                                                </div>
                                                <blockquote class="mt-1.5 border-l-2 border-indigo-500/40 pl-3 italic text-slate-300">
                                                    "{{ $evidence->evidence_excerpt }}"
                                                </blockquote>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="flex shrink-0 flex-wrap items-center gap-2">
                                    @if ($fact->verification_status !== 'owner_confirmed')
                                        <form action="{{ route('businesses.verification.facts.confirm', [$business, $fact]) }}" method="POST">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="inline-flex items-center rounded-lg border border-emerald-500/30 bg-emerald-500/15 px-3 py-1.5 text-xs font-semibold text-emerald-200 transition hover:bg-emerald-500/25 hover:text-white"
                                            >
                                                Confirm
                                            </button>
                                        </form>
                                    @endif

                                    @if ($fact->verification_status !== 'rejected')
                                        <form action="{{ route('businesses.verification.facts.reject', [$business, $fact]) }}" method="POST">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="inline-flex items-center rounded-lg border border-rose-500/30 bg-rose-500/10 px-3 py-1.5 text-xs font-semibold text-rose-200 transition hover:bg-rose-500/20 hover:text-white"
                                            >
                                                Reject
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
