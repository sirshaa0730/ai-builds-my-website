@extends('layouts.app')

@section('title', 'Create Business — AI Builds My Website')

@section('content')
    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-indigo-400">
                    Onboarding &middot; Step 1
                </p>
                <h1 class="mt-1.5 text-2xl font-semibold tracking-tight text-white sm:text-3xl">
                    Register your business
                </h1>
                <p class="mt-2 text-sm text-slate-400">
                    Provide your core business details below. Fields marked with <span class="text-rose-400">*</span> are required.
                </p>
            </div>

            <div class="inline-flex items-center gap-2 self-start rounded-full border border-slate-800 bg-slate-900 px-3 py-1.5 text-xs text-slate-300">
                <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                Initial status: <span class="font-medium text-white">Draft</span>
            </div>
        </div>

        @if (session('status'))
            @php
                $createdBusiness = session('created_business');
            @endphp
            <div
                role="status"
                class="mb-6 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-5 text-emerald-100 shadow-sm"
            >
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                    </svg>
                    <div class="flex-1 text-sm">
                        <p class="font-semibold text-emerald-200">{{ session('status') }}</p>
                        @if (is_array($createdBusiness))
                            <dl class="mt-3 grid gap-2 rounded-xl border border-emerald-500/20 bg-slate-950/50 p-3.5 text-xs sm:grid-cols-3">
                                <div>
                                    <dt class="text-slate-400">Business Name</dt>
                                    <dd class="mt-0.5 font-medium text-white">{{ $createdBusiness['name'] }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Generated Slug</dt>
                                    <dd class="mt-0.5 font-mono text-emerald-300">{{ $createdBusiness['slug'] }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Location &amp; Status</dt>
                                    <dd class="mt-0.5 text-slate-200">
                                        {{ $createdBusiness['city'] }}, {{ $createdBusiness['country'] }}
                                        <span class="ml-1.5 inline-flex rounded-full bg-amber-500/20 px-2 py-0.5 text-[11px] font-medium uppercase tracking-wide text-amber-300">
                                            {{ $createdBusiness['status'] }}
                                        </span>
                                    </dd>
                                </div>
                            </dl>
                            @if (isset($createdBusiness['id']))
                                <div class="mt-3">
                                    <a
                                        href="{{ route('businesses.sources.index', $createdBusiness['id']) }}"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-500/20 px-3 py-1.5 text-xs font-semibold text-emerald-200 ring-1 ring-emerald-400/30 transition hover:bg-emerald-500/30 hover:text-white"
                                    >
                                        Manage Business Sources
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div
                role="alert"
                class="mb-6 rounded-2xl border border-rose-500/30 bg-rose-500/10 p-5 text-sm text-rose-100"
            >
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        <p class="font-semibold text-rose-200">Please review the highlighted fields before continuing.</p>
                        <ul class="mt-2 list-disc space-y-1 pl-4 text-xs text-rose-200/90">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <form
            action="{{ route('businesses.store') }}"
            method="POST"
            novalidate
            data-loading-form
            class="space-y-8 rounded-2xl border border-slate-800 bg-slate-900/70 p-6 shadow-xl shadow-black/30 sm:p-8"
        >
            @csrf

            <section aria-labelledby="section-identity">
                <div class="border-b border-slate-800 pb-4">
                    <h2 id="section-identity" class="text-base font-semibold text-white">
                        Business Identity
                    </h2>
                    <p class="mt-1 text-xs text-slate-400">
                        Tell us what your business is called and what it does.
                    </p>
                </div>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="name" class="block text-sm font-medium text-slate-200">
                            Business Name <span class="text-rose-400">*</span>
                        </label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            required
                            maxlength="255"
                            value="{{ old('name') }}"
                            placeholder="e.g. Northside Roasters"
                            @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif
                            class="mt-2 block w-full rounded-xl border bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:outline-none focus:ring-2 {{ $errors->has('name') ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-slate-700/80 focus:border-indigo-400 focus:ring-indigo-500/30' }}"
                        >
                        @error('name')
                            <p id="name-error" class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="category" class="block text-sm font-medium text-slate-200">
                            Category / Industry
                        </label>
                        <input
                            id="category"
                            name="category"
                            type="text"
                            maxlength="120"
                            value="{{ old('category') }}"
                            placeholder="e.g. Specialty Coffee, Dental Clinic, B2B SaaS"
                            @if ($errors->has('category')) aria-invalid="true" aria-describedby="category-error" @endif
                            class="mt-2 block w-full rounded-xl border bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:outline-none focus:ring-2 {{ $errors->has('category') ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-slate-700/80 focus:border-indigo-400 focus:ring-indigo-500/30' }}"
                        >
                        @error('category')
                            <p id="category-error" class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="description" class="block text-sm font-medium text-slate-200">
                            Description
                        </label>
                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            maxlength="2000"
                            placeholder="Briefly describe your products, services, and target customers..."
                            @if ($errors->has('description')) aria-invalid="true" aria-describedby="description-error" @endif
                            class="mt-2 block w-full rounded-xl border bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:outline-none focus:ring-2 {{ $errors->has('description') ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-slate-700/80 focus:border-indigo-400 focus:ring-indigo-500/30' }}"
                        >{{ old('description') }}</textarea>
                        @error('description')
                            <p id="description-error" class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <section aria-labelledby="section-location">
                <div class="border-b border-slate-800 pb-4">
                    <h2 id="section-location" class="text-base font-semibold text-white">
                        Location Details
                    </h2>
                    <p class="mt-1 text-xs text-slate-400">
                        Specify where the business operates.
                    </p>
                </div>

                <div class="mt-5 grid gap-5 sm:grid-cols-3">
                    <div>
                        <label for="city" class="block text-sm font-medium text-slate-200">
                            City <span class="text-rose-400">*</span>
                        </label>
                        <input
                            id="city"
                            name="city"
                            type="text"
                            required
                            maxlength="120"
                            value="{{ old('city') }}"
                            placeholder="e.g. Austin"
                            @if ($errors->has('city')) aria-invalid="true" aria-describedby="city-error" @endif
                            class="mt-2 block w-full rounded-xl border bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:outline-none focus:ring-2 {{ $errors->has('city') ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-slate-700/80 focus:border-indigo-400 focus:ring-indigo-500/30' }}"
                        >
                        @error('city')
                            <p id="city-error" class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="state" class="block text-sm font-medium text-slate-200">
                            State / Province
                        </label>
                        <input
                            id="state"
                            name="state"
                            type="text"
                            maxlength="120"
                            value="{{ old('state') }}"
                            placeholder="e.g. Texas"
                            @if ($errors->has('state')) aria-invalid="true" aria-describedby="state-error" @endif
                            class="mt-2 block w-full rounded-xl border bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:outline-none focus:ring-2 {{ $errors->has('state') ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-slate-700/80 focus:border-indigo-400 focus:ring-indigo-500/30' }}"
                        >
                        @error('state')
                            <p id="state-error" class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="country" class="block text-sm font-medium text-slate-200">
                            Country <span class="text-rose-400">*</span>
                        </label>
                        <input
                            id="country"
                            name="country"
                            type="text"
                            required
                            maxlength="120"
                            value="{{ old('country') }}"
                            placeholder="e.g. United States"
                            @if ($errors->has('country')) aria-invalid="true" aria-describedby="country-error" @endif
                            class="mt-2 block w-full rounded-xl border bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:outline-none focus:ring-2 {{ $errors->has('country') ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-slate-700/80 focus:border-indigo-400 focus:ring-indigo-500/30' }}"
                        >
                        @error('country')
                            <p id="country-error" class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-3">
                        <label for="address" class="block text-sm font-medium text-slate-200">
                            Street Address
                        </label>
                        <input
                            id="address"
                            name="address"
                            type="text"
                            maxlength="500"
                            value="{{ old('address') }}"
                            placeholder="e.g. 412 Congress Ave, Suite 300"
                            @if ($errors->has('address')) aria-invalid="true" aria-describedby="address-error" @endif
                            class="mt-2 block w-full rounded-xl border bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:outline-none focus:ring-2 {{ $errors->has('address') ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-slate-700/80 focus:border-indigo-400 focus:ring-indigo-500/30' }}"
                        >
                        @error('address')
                            <p id="address-error" class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <section aria-labelledby="section-contact">
                <div class="border-b border-slate-800 pb-4">
                    <h2 id="section-contact" class="text-base font-semibold text-white">
                        Contact &amp; Web Presence
                    </h2>
                    <p class="mt-1 text-xs text-slate-400">
                        Optional contact channels customers can use to reach you.
                    </p>
                </div>

                <div class="mt-5 grid gap-5 sm:grid-cols-3">
                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-200">
                            Business Email
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            maxlength="255"
                            value="{{ old('email') }}"
                            placeholder="hello@business.com"
                            @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                            class="mt-2 block w-full rounded-xl border bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:outline-none focus:ring-2 {{ $errors->has('email') ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-slate-700/80 focus:border-indigo-400 focus:ring-indigo-500/30' }}"
                        >
                        @error('email')
                            <p id="email-error" class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-slate-200">
                            Phone Number
                        </label>
                        <input
                            id="phone"
                            name="phone"
                            type="text"
                            maxlength="50"
                            value="{{ old('phone') }}"
                            placeholder="+1 (555) 234-5678"
                            @if ($errors->has('phone')) aria-invalid="true" aria-describedby="phone-error" @endif
                            class="mt-2 block w-full rounded-xl border bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:outline-none focus:ring-2 {{ $errors->has('phone') ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-slate-700/80 focus:border-indigo-400 focus:ring-indigo-500/30' }}"
                        >
                        @error('phone')
                            <p id="phone-error" class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="website_url" class="block text-sm font-medium text-slate-200">
                            Existing Website URL
                        </label>
                        <input
                            id="website_url"
                            name="website_url"
                            type="url"
                            maxlength="500"
                            value="{{ old('website_url') }}"
                            placeholder="https://example.com"
                            @if ($errors->has('website_url')) aria-invalid="true" aria-describedby="website-url-error" @endif
                            class="mt-2 block w-full rounded-xl border bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:outline-none focus:ring-2 {{ $errors->has('website_url') ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-slate-700/80 focus:border-indigo-400 focus:ring-indigo-500/30' }}"
                        >
                        @error('website_url')
                            <p id="website-url-error" class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <div class="flex flex-col-reverse items-stretch justify-between gap-4 border-t border-slate-800 pt-6 sm:flex-row sm:items-center">
                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-700 bg-slate-900 px-4 py-2.5 text-sm font-medium text-slate-300 transition hover:border-slate-600 hover:text-white"
                >
                    Back to Overview
                </a>

                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-500 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/25 transition hover:bg-indigo-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span data-label-default>Create Business Profile</span>
                    <span data-label-loading class="hidden items-center gap-2">
                        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
                        </svg>
                        Saving Business...
                    </span>
                </button>
            </div>
        </form>
    </div>
@endsection
