@extends('layouts.app')

@section('title', 'AI Builds My Website — Craft Your Business Website')

@section('content')
    <section class="mx-auto max-w-6xl px-4 pb-16 pt-12 sm:px-6 sm:pb-24 sm:pt-20 lg:px-8 lg:pt-24">
        <div class="grid items-start gap-12 lg:grid-cols-12 lg:gap-14">
            {{-- Editorial Welcome Narrative --}}
            <div class="lg:col-span-7 lg:pt-4">
                <p class="inline-flex items-center gap-2.5 text-xs font-medium uppercase tracking-[0.22em] text-amber-200/85">
                    <span class="h-px w-6 bg-amber-200/60" aria-hidden="true"></span>
                    Bespoke AI Website Studio
                </p>

                <h1
                    class="mt-6 text-4xl font-medium tracking-[-0.025em] text-[#F7F4EC] sm:text-5xl lg:text-[3.5rem] lg:leading-[1.08]"
                    style="font-family: var(--font-display-serif);"
                >
                    Your business deserves a website as unique as it is.
                </h1>

                <p class="mt-6 max-w-xl text-base leading-relaxed text-stone-300 sm:text-lg">
                    Tell us about your business. We'll help transform your information, products and personality into a website that feels entirely yours.
                </p>

                <div class="mt-9 flex flex-wrap items-center gap-5">
                    <a
                        href="{{ route('projects.index') }}"
                        class="group inline-flex items-center gap-2 border-b border-stone-500/70 pb-1 text-sm font-medium text-stone-100 transition hover:border-amber-200 hover:text-amber-100"
                    >
                        <span>My Projects</span>
                        <span class="transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                    </a>

                    <span class="text-stone-700" aria-hidden="true">/</span>

                    <a
                        href="{{ route('businesses.create') }}"
                        class="text-xs font-medium text-stone-400 transition hover:text-stone-200"
                    >
                        Prefer to enter full contact details first?
                    </a>
                </div>
            </div>

            {{-- Primary Welcome Start Form --}}
            <div class="lg:col-span-5">
                <div class="rounded-2xl border border-white/[0.11] bg-gradient-to-b from-[#141821] to-[#0F1219] p-6 shadow-2xl shadow-black/50 sm:p-8">
                    <div class="border-b border-white/[0.08] pb-4">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-stone-400">
                            Start a new website
                        </p>
                        <h2 class="mt-1.5 text-lg font-medium tracking-tight text-white">
                            Begin with two essentials
                        </h2>
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="mt-5 rounded-xl border border-rose-500/35 bg-rose-500/10 p-4 text-xs text-rose-100">
                            <p class="font-semibold text-rose-200">Please check the highlighted fields:</p>
                            <ul class="mt-1.5 list-disc space-y-1 pl-4 text-rose-200/90">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('welcome.start') }}" method="POST" class="mt-6 space-y-5">
                        @csrf

                        <div>
                            <label for="welcome-business-name" class="block text-xs font-medium text-stone-200">
                                Business name <span class="text-amber-300">*</span>
                            </label>
                            <input
                                id="welcome-business-name"
                                name="name"
                                type="text"
                                required
                                maxlength="255"
                                value="{{ old('name') }}"
                                placeholder="e.g. Northside Roasters"
                                autocomplete="organization"
                                class="mt-2 block w-full rounded-xl border border-white/15 bg-[#090B0F] px-4 py-3 text-sm text-white placeholder:text-stone-500 transition focus:border-amber-200/70 focus:outline-none focus:ring-2 focus:ring-amber-200/20"
                            >
                            @error('name')
                                <p class="mt-1.5 text-xs text-rose-300">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="welcome-location" class="block text-xs font-medium text-stone-200">
                                City / location <span class="text-amber-300">*</span>
                            </label>
                            <input
                                id="welcome-location"
                                name="location"
                                type="text"
                                required
                                maxlength="255"
                                value="{{ old('location') }}"
                                placeholder="e.g. Austin, Texas or Bengaluru, India"
                                autocomplete="address-level2"
                                class="mt-2 block w-full rounded-xl border border-white/15 bg-[#090B0F] px-4 py-3 text-sm text-white placeholder:text-stone-500 transition focus:border-amber-200/70 focus:outline-none focus:ring-2 focus:ring-amber-200/20"
                            >
                            <p class="mt-1.5 text-[11px] text-stone-500">
                                Enter a city or &ldquo;City, Country&rdquo; so research and verification stay grounded to your real location.
                            </p>
                            @error('location')
                                <p class="mt-1.5 text-xs text-rose-300">{{ $message }}</p>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="group inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#F5F2EB] px-5 py-3.5 text-sm font-semibold text-[#0B0D12] shadow-lg shadow-black/30 transition duration-200 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-200"
                        >
                            <span>Create my website</span>
                            <span class="transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                        </button>
                    </form>

                    <p class="mt-5 text-[11px] leading-relaxed text-stone-400">
                        You will be guided straight to source collection so your website is crafted strictly from real, owner-reviewed facts.
                    </p>
                </div>
            </div>
        </div>

        {{-- Five-Stage Process --}}
        <div class="mt-20 border-t border-white/[0.08] pt-12 sm:mt-24 sm:pt-14">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-stone-400">
                        How it works
                    </p>
                    <h2
                        class="mt-1.5 text-2xl font-medium tracking-tight text-[#F7F4EC] sm:text-3xl"
                        style="font-family: var(--font-display-serif);"
                    >
                        From raw business materials to a published website.
                    </h2>
                </div>
                <p class="max-w-sm text-xs leading-relaxed text-stone-400">
                    Every stage keeps you in control of accuracy, design structure, and visual personality.
                </p>
            </div>

            <ol class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-5">
                <li class="border-t border-white/[0.1] pt-5">
                    <span class="text-xs font-semibold tracking-widest text-amber-200/80" style="font-family: var(--font-display-grotesk);">01</span>
                    <h3 class="mt-3 text-sm font-semibold text-stone-100">
                        Tell us about your business.
                    </h3>
                    <p class="mt-2 text-xs leading-relaxed text-stone-400">
                        Start with your business name and city to open a private draft project workspace.
                    </p>
                </li>

                <li class="border-t border-white/[0.1] pt-5">
                    <span class="text-xs font-semibold tracking-widest text-amber-200/80" style="font-family: var(--font-display-grotesk);">02</span>
                    <h3 class="mt-3 text-sm font-semibold text-stone-100">
                        Share your information and sources.
                    </h3>
                    <p class="mt-2 text-xs leading-relaxed text-stone-400">
                        Upload PDFs, menus, price lists, photos, add links, or discover public business listings.
                    </p>
                </li>

                <li class="border-t border-white/[0.1] pt-5">
                    <span class="text-xs font-semibold tracking-widest text-amber-200/80" style="font-family: var(--font-display-grotesk);">03</span>
                    <h3 class="mt-3 text-sm font-semibold text-stone-100">
                        Verify the facts.
                    </h3>
                    <p class="mt-2 text-xs leading-relaxed text-stone-400">
                        Confirm extracted details against source excerpts and resolve any conflicting claims.
                    </p>
                </li>

                <li class="border-t border-white/[0.1] pt-5">
                    <span class="text-xs font-semibold tracking-widest text-amber-200/80" style="font-family: var(--font-display-grotesk);">04</span>
                    <h3 class="mt-3 text-sm font-semibold text-stone-100">
                        Generate and personalise your website.
                    </h3>
                    <p class="mt-2 text-xs leading-relaxed text-stone-400">
                        Generate section layouts and customise palettes, light or dark mode, and typography live.
                    </p>
                </li>

                <li class="border-t border-white/[0.1] pt-5">
                    <span class="text-xs font-semibold tracking-widest text-amber-200/80" style="font-family: var(--font-display-grotesk);">05</span>
                    <h3 class="mt-3 text-sm font-semibold text-stone-100">
                        Publish it.
                    </h3>
                    <p class="mt-2 text-xs leading-relaxed text-stone-400">
                        Pass the factual integrity gate and publish an immutable snapshot at your own slug URL.
                    </p>
                </li>
            </ol>
        </div>
    </section>
@endsection
