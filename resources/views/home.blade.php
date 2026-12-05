@extends('layouts.app')

@section('title', 'AI Builds My Website — Business Onboarding')

@section('content')
    <section class="mx-auto max-w-5xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
        <div class="mx-auto max-w-3xl text-center">
            <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-indigo-500/30 bg-indigo-500/10 px-3.5 py-1 text-xs font-medium text-indigo-300">
                <span class="h-1.5 w-1.5 rounded-full bg-indigo-400"></span>
                Milestone 1 &middot; Business Core Foundation
            </div>

            <h1 class="text-4xl font-semibold tracking-tight text-white sm:text-5xl">
                Launch your business profile before your site takes shape.
            </h1>

            <p class="mt-5 text-base leading-relaxed text-slate-400 sm:text-lg">
                Start by registering your verified business identity, location, and contact details. Each onboarding submission creates a clean, draft business workspace ready for upcoming build steps.
            </p>

            <div class="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a
                    href="{{ route('businesses.create') }}"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-500 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-500/25 transition hover:bg-indigo-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400 sm:w-auto"
                >
                    Start Business Onboarding
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                    </svg>
                </a>
            </div>
        </div>

        <div class="mt-16 grid gap-5 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-6">
                <p class="text-xs font-semibold uppercase tracking-wider text-indigo-400">01 &middot; Identity</p>
                <h2 class="mt-2 text-base font-semibold text-white">Structured Business Profile</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-400">
                    Capture business name, industry category, and overview with automatic collision-safe slug generation.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-6">
                <p class="text-xs font-semibold uppercase tracking-wider text-cyan-400">02 &middot; Location</p>
                <h2 class="mt-2 text-base font-semibold text-white">Regional &amp; Address Context</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-400">
                    Store required city and country details alongside optional state and street address information.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-6">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-400">03 &middot; Contact</p>
                <h2 class="mt-2 text-base font-semibold text-white">Validated Channels</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-400">
                    Safely validate optional email, phone, and website URLs before saving your business in draft status.
                </p>
            </div>
        </div>
    </section>
@endsection
