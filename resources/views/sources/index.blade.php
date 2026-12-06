@extends('layouts.app')

@section('title', "Sources — {$business->name}")

@section('content')
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <div class="mb-8 flex flex-col gap-4 border-b border-slate-800 pb-6 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-indigo-400">
                    Onboarding &middot; Step 2 &middot; Source Ingestion
                </p>
                <h1 class="mt-1.5 text-2xl font-semibold tracking-tight text-white sm:text-3xl">
                    {{ $business->name }}
                </h1>
                <p class="mt-1.5 text-sm text-slate-400">
                    {{ $business->city }}, {{ $business->country }}
                    <span class="mx-2 text-slate-600">&middot;</span>
                    Slug: <span class="font-mono text-slate-300">{{ $business->slug }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="rounded-full border border-slate-700 bg-slate-900 px-3 py-1 text-slate-300">
                    Total: <strong class="text-white">{{ $summary['total'] }}</strong>
                </span>
                <span class="rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3 py-1 text-emerald-300">
                    Processed: <strong>{{ $summary['processed'] }}</strong>
                </span>
                <span class="rounded-full border border-cyan-500/30 bg-cyan-500/10 px-3 py-1 text-cyan-300">
                    Media Stored: <strong>{{ $summary['stored'] }}</strong>
                </span>
                <span class="rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1 text-amber-300">
                    Unavailable / Errors: <strong>{{ $summary['attention'] }}</strong>
                </span>
                <a
                    href="{{ route('businesses.verification.index', $business) }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-indigo-500 px-3.5 py-1.5 font-semibold text-white transition hover:bg-indigo-400"
                >
                    Verification Dashboard &rarr;
                </a>
            </div>
        </div>

        @if (session('status'))
            <div
                role="status"
                class="mb-6 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-5 py-4 text-sm text-emerald-100"
            >
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div
                role="alert"
                class="mb-6 rounded-2xl border border-rose-500/30 bg-rose-500/10 p-5 text-sm text-rose-100"
            >
                <p class="font-semibold text-rose-200">Unable to ingest source. Please check the errors below:</p>
                <ul class="mt-2 list-disc space-y-1 pl-4 text-xs text-rose-200/90">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- AI Web Research & Source Discovery Panel --}}
        <section class="mb-6 rounded-2xl border border-indigo-500/30 bg-slate-900/80 p-6 shadow-lg shadow-black/20">
            <div class="flex flex-col gap-4 border-b border-slate-800 pb-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-semibold text-white">Verified Web Research &amp; Source Discovery</h2>
                        <span class="rounded-full border border-indigo-400/30 bg-indigo-500/10 px-2.5 py-0.5 text-[11px] font-medium text-indigo-200">
                            Discovered: {{ $summary['discovered'] ?? 0 }}
                        </span>
                        @if (($summary['ambiguous'] ?? 0) > 0)
                            <span class="rounded-full border border-amber-400/30 bg-amber-500/10 px-2.5 py-0.5 text-[11px] font-medium text-amber-200">
                                Ambiguous Identity: {{ $summary['ambiguous'] }}
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-slate-400">
                        Searches free public sources using <strong class="text-slate-200">{{ $business->name }}</strong> ({{ $business->city ?: 'any city' }}, {{ $business->country }}) to discover your website, address, hours, and listings. Discovered results enter <strong class="text-slate-200">unverified</strong> for your review.
                    </p>
                </div>

                <form
                    action="{{ route('businesses.research.run', $business) }}"
                    method="POST"
                    data-loading-form
                    class="flex flex-wrap items-center gap-2.5"
                >
                    @csrf
                    <label for="focus_query" class="sr-only">Optional Research Focus</label>
                    <input
                        id="focus_query"
                        name="focus_query"
                        type="text"
                        maxlength="120"
                        value="{{ old('focus_query') }}"
                        placeholder="Optional focus (e.g. menu, hours, official site)"
                        class="w-64 rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2 text-xs text-white placeholder:text-slate-500 focus:border-indigo-400 focus:outline-none"
                    >
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-indigo-500/20 transition hover:bg-indigo-400 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <span data-label-default>Discover Sources on Web</span>
                        <span data-label-loading class="hidden items-center gap-2">Researching Web...</span>
                    </button>
                </form>
            </div>

            @if ($latestResearchRun !== null)
                <div class="mt-4 flex flex-col gap-3 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-slate-300">
                        <span>
                            Last research query: <strong class="text-white">{{ $latestResearchRun->search_query }}</strong>
                            @if ($latestResearchRun->completed_at)
                                <span class="ml-2 text-slate-500">&middot; {{ $latestResearchRun->completed_at->diffForHumans() }}</span>
                            @endif
                        </span>
                        <span class="rounded-full border border-slate-700 bg-slate-950 px-2.5 py-0.5 text-[11px] uppercase tracking-wide text-slate-300">
                            Run Status: {{ $latestResearchRun->status }}
                        </span>
                    </div>

                    @if (is_array($latestResearchRun->provider_statuses))
                        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($latestResearchRun->provider_statuses as $providerStatus)
                                @php
                                    $pStat = $providerStatus['status'] ?? 'unknown';
                                    $pClass = match ($pStat) {
                                        'ok' => 'border-emerald-500/30 bg-emerald-500/5 text-emerald-200',
                                        'empty' => 'border-slate-700 bg-slate-950/60 text-slate-300',
                                        'quota_exceeded', 'unavailable' => 'border-amber-500/30 bg-amber-500/5 text-amber-200',
                                        default => 'border-rose-500/30 bg-rose-500/5 text-rose-200',
                                    };
                                @endphp
                                <div class="rounded-xl border px-3 py-2 {{ $pClass }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold">{{ $providerStatus['label'] ?? 'Provider' }}</span>
                                        <span class="font-mono text-[10px] uppercase">{{ $pStat }} ({{ $providerStatus['count'] ?? 0 }})</span>
                                    </div>
                                    @if (! empty($providerStatus['message']))
                                        <p class="mt-1 text-[11px] opacity-80">{{ \Illuminate\Support\Str::limit($providerStatus['message'], 90) }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- File Upload Card --}}
            <section class="rounded-2xl border border-slate-800 bg-slate-900/70 p-6 shadow-lg shadow-black/20">
                <div class="border-b border-slate-800 pb-4">
                    <h2 class="text-base font-semibold text-white">Upload Files &amp; Documents</h2>
                    <p class="mt-1 text-xs text-slate-400">
                        Accepted: PDF, JPEG, PNG, WebP (max 10 MB). Stored securely on private disk.
                    </p>
                </div>

                <form
                    action="{{ route('businesses.sources.files.store', $business) }}"
                    method="POST"
                    enctype="multipart/form-data"
                    data-loading-form
                    class="mt-5 space-y-4"
                >
                    @csrf

                    <div>
                        <label for="file_source_type" class="block text-sm font-medium text-slate-200">
                            File Source Type <span class="text-rose-400">*</span>
                        </label>
                        <select
                            id="file_source_type"
                            name="source_type"
                            required
                            class="mt-2 block w-full rounded-xl border border-slate-700/80 bg-slate-950/80 px-3.5 py-2.5 text-sm text-white focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        >
                            <option value="pdf" @selected(old('source_type') === 'pdf')>PDF Document (Company brochure / profile)</option>
                            <option value="price_list" @selected(old('source_type') === 'price_list')>Price List / Menu (PDF or Image)</option>
                            <option value="photo" @selected(old('source_type') === 'photo')>Business Photograph (JPEG, PNG, WebP)</option>
                        </select>
                    </div>

                    <div>
                        <label for="file" class="block text-sm font-medium text-slate-200">
                            Select File <span class="text-rose-400">*</span>
                        </label>
                        <input
                            id="file"
                            name="file"
                            type="file"
                            required
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            class="mt-2 block w-full rounded-xl border border-slate-700/80 bg-slate-950/80 px-3.5 py-2 text-sm text-slate-300 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-500/20 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-200 hover:file:bg-indigo-500/30 focus:border-indigo-400 focus:outline-none"
                        >
                        @error('file')
                            <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                        <p class="mt-2 text-[11px] text-slate-500">
                            Selectable text is extracted from PDFs automatically. Scanned PDFs require OCR (not yet supported) and will be flagged honestly.
                        </p>
                    </div>

                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-500 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/20 transition hover:bg-indigo-400 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <span data-label-default>Upload &amp; Process File</span>
                        <span data-label-loading class="hidden items-center gap-2">Uploading...</span>
                    </button>
                </form>
            </section>

            {{-- URL Ingestion Card --}}
            <section class="rounded-2xl border border-slate-800 bg-slate-900/70 p-6 shadow-lg shadow-black/20">
                <div class="border-b border-slate-800 pb-4">
                    <h2 class="text-base font-semibold text-white">Add Website &amp; Social Links</h2>
                    <p class="mt-1 text-xs text-slate-400">
                        Register your public website, social profiles, or Google Business listing URL.
                    </p>
                </div>

                <form
                    action="{{ route('businesses.sources.urls.store', $business) }}"
                    method="POST"
                    data-loading-form
                    class="mt-5 space-y-4"
                >
                    @csrf

                    <div>
                        <label for="url_source_type" class="block text-sm font-medium text-slate-200">
                            Link Type <span class="text-rose-400">*</span>
                        </label>
                        <select
                            id="url_source_type"
                            name="source_type"
                            required
                            class="mt-2 block w-full rounded-xl border border-slate-700/80 bg-slate-950/80 px-3.5 py-2.5 text-sm text-white focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        >
                            <option value="website_url" @selected(old('source_type') === 'website_url')>Public Website URL</option>
                            <option value="instagram_url" @selected(old('source_type') === 'instagram_url')>Instagram URL</option>
                            <option value="facebook_url" @selected(old('source_type') === 'facebook_url')>Facebook URL</option>
                            <option value="google_business_url" @selected(old('source_type') === 'google_business_url')>Google Business Listing URL</option>
                        </select>
                    </div>

                    <div>
                        <label for="source_url" class="block text-sm font-medium text-slate-200">
                            URL <span class="text-rose-400">*</span>
                        </label>
                        <input
                            id="source_url"
                            name="source_url"
                            type="url"
                            required
                            maxlength="2048"
                            value="{{ old('source_url') }}"
                            placeholder="https://example.com"
                            class="mt-2 block w-full rounded-xl border border-slate-700/80 bg-slate-950/80 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        >
                        @error('source_url')
                            <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                        <p class="mt-2 text-[11px] text-slate-500">
                            Public websites are retrieved safely (localhost/private IPs blocked). Social media and Google Business links are preserved without fabricating unavailable data.
                        </p>
                    </div>

                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-indigo-400/40 bg-indigo-500/20 px-5 py-2.5 text-sm font-semibold text-indigo-100 transition hover:bg-indigo-500/30 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <span data-label-default>Add URL Source</span>
                        <span data-label-loading class="hidden items-center gap-2">Checking URL...</span>
                    </button>
                </form>
            </section>
        </div>

        {{-- Sources List --}}
        <section class="mt-8 rounded-2xl border border-slate-800 bg-slate-900/70 p-6 shadow-lg shadow-black/20">
            <div class="flex items-center justify-between border-b border-slate-800 pb-4">
                <div>
                    <h2 class="text-base font-semibold text-white">Registered Sources</h2>
                    <p class="mt-1 text-xs text-slate-400">
                        Only sources marked <span class="font-medium text-emerald-300">Processed (Text Extracted)</span> produced extracted text content.
                    </p>
                </div>
            </div>

            @if ($sources->isEmpty())
                <div class="py-10 text-center text-sm text-slate-400">
                    No sources have been added for this business yet. Upload a PDF, price list, photograph, or add a website/social link above.
                </div>
            @else
                <ul class="divide-y divide-slate-800">
                    @foreach ($sources as $source)
                        @php
                            $badgeClasses = match ($source->extraction_status) {
                                'processed' => 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300',
                                'stored' => 'border-cyan-500/30 bg-cyan-500/10 text-cyan-300',
                                'ocr_required', 'blocked' => 'border-amber-500/30 bg-amber-500/10 text-amber-300',
                                'failed' => 'border-rose-500/30 bg-rose-500/10 text-rose-300',
                                default => 'border-slate-700 bg-slate-800 text-slate-300',
                            };
                        @endphp
                        <li class="py-5">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-md bg-slate-800 px-2.5 py-0.5 text-xs font-medium text-slate-200">
                                            {{ $source->typeLabel() }}
                                        </span>
                                        <span class="rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $badgeClasses }}">
                                            {{ $source->statusLabel() }}
                                        </span>
                                        @if ($source->formattedFileSize())
                                            <span class="text-xs text-slate-500">
                                                {{ $source->formattedFileSize() }}
                                            </span>
                                        @endif
                                        @if ($source->mime_type)
                                            <span class="font-mono text-[11px] text-slate-500">
                                                {{ $source->mime_type }}
                                            </span>
                                        @endif
                                        @if ($source->isDiscoveredFromResearch())
                                            <span class="rounded-full border border-indigo-500/30 bg-indigo-500/10 px-2.5 py-0.5 text-[11px] font-medium text-indigo-200">
                                                {{ $source->discovery_provider ?? $source->discovery_origin }}
                                            </span>
                                            @php
                                                $identityBadge = match ($source->identity_status) {
                                                    'confirmed' => 'border-emerald-500/30 bg-emerald-500/10 text-emerald-200',
                                                    'high_match' => 'border-cyan-500/30 bg-cyan-500/10 text-cyan-200',
                                                    'ambiguous' => 'border-amber-500/30 bg-amber-500/10 text-amber-200',
                                                    'rejected_identity' => 'border-rose-500/30 bg-rose-500/10 text-rose-200',
                                                    default => 'border-slate-700 bg-slate-800 text-slate-300',
                                                };
                                                $identityLabel = match ($source->identity_status) {
                                                    'confirmed' => 'Identity Confirmed',
                                                    'high_match' => 'High Identity Match',
                                                    'ambiguous' => 'Ambiguous Identity — Review Needed',
                                                    'rejected_identity' => 'Rejected (Wrong Business)',
                                                    default => $source->identity_status,
                                                };
                                            @endphp
                                            <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $identityBadge }}">
                                                {{ $identityLabel }}
                                            </span>
                                        @endif
                                    </div>

                                    @if ($source->page_title)
                                        <p class="text-sm font-semibold text-white">
                                            {{ $source->page_title }}
                                        </p>
                                    @endif

                                    <p class="truncate text-sm font-medium text-white">
                                        @if ($source->isUrlSource() && $source->source_url)
                                            <a
                                                href="{{ $source->source_url }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-indigo-300 underline decoration-indigo-500/40 underline-offset-2 hover:text-indigo-200"
                                            >
                                                {{ $source->source_url }}
                                            </a>
                                        @else
                                            {{ $source->original_name }}
                                        @endif
                                    </p>

                                    @if ($source->retrieved_at)
                                        <p class="text-[11px] text-slate-500">
                                            Retrieved {{ $source->retrieved_at->toDayDateTimeString() }} UTC
                                            @if ($source->search_query)
                                                &middot; Query: "{{ $source->search_query }}"
                                            @endif
                                        </p>
                                    @endif

                                    @if (! empty($source->provider_metadata['identity_reason']))
                                        <p class="text-xs text-slate-400">
                                            {{ $source->provider_metadata['identity_reason'] }}
                                        </p>
                                    @endif

                                    @if (! empty($source->provider_metadata['snippet']) && ! $source->isProcessed())
                                        <p class="rounded-xl border border-slate-800 bg-slate-950/60 px-3 py-2 text-xs text-slate-300">
                                            {{ $source->provider_metadata['snippet'] }}
                                        </p>
                                    @endif

                                    @if ($source->extraction_error)
                                        <p class="rounded-xl border border-amber-500/20 bg-amber-500/5 px-3 py-2 text-xs text-amber-200">
                                            {{ $source->extraction_error }}
                                        </p>
                                    @endif

                                    @if ($source->isProcessed() && $source->extracted_text)
                                        <div class="rounded-xl border border-slate-800 bg-slate-950/70 p-3 text-xs leading-relaxed text-slate-300">
                                            <p class="mb-1 text-[11px] font-semibold uppercase tracking-wider text-emerald-400">
                                                Extracted Text Preview
                                            </p>
                                            <p>{{ \Illuminate\Support\Str::limit($source->extracted_text, 280) }}</p>
                                        </div>
                                    @endif
                                </div>

                                <div class="flex shrink-0 flex-wrap items-center gap-2">
                                    @if ($source->isDiscoveredFromResearch() && $source->identity_status === 'ambiguous')
                                        <form action="{{ route('businesses.research.sources.identity', [$business, $source]) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="decision" value="confirm">
                                            <button
                                                type="submit"
                                                class="inline-flex items-center rounded-lg border border-emerald-500/30 bg-emerald-500/15 px-3 py-1.5 text-xs font-semibold text-emerald-200 transition hover:bg-emerald-500/25 hover:text-white"
                                            >
                                                Confirm This Business
                                            </button>
                                        </form>
                                        <form action="{{ route('businesses.research.sources.identity', [$business, $source]) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="decision" value="reject">
                                            <button
                                                type="submit"
                                                class="inline-flex items-center rounded-lg border border-amber-500/30 bg-amber-500/10 px-3 py-1.5 text-xs font-medium text-amber-200 transition hover:bg-amber-500/20 hover:text-white"
                                            >
                                                Not Our Business
                                            </button>
                                        </form>
                                    @elseif ($source->isDiscoveredFromResearch() && in_array($source->identity_status, ['high_match', 'confirmed'], true))
                                        <form action="{{ route('businesses.research.sources.identity', [$business, $source]) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="decision" value="reject">
                                            <button
                                                type="submit"
                                                class="inline-flex items-center rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs font-medium text-slate-300 transition hover:border-amber-500/40 hover:text-amber-200"
                                            >
                                                Wrong Business
                                            </button>
                                        </form>
                                    @endif

                                    <form
                                        action="{{ route('businesses.sources.destroy', [$business, $source]) }}"
                                        method="POST"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="inline-flex items-center rounded-lg border border-rose-500/30 bg-rose-500/10 px-3 py-1.5 text-xs font-medium text-rose-200 transition hover:bg-rose-500/20 hover:text-white"
                                        >
                                            Remove
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
