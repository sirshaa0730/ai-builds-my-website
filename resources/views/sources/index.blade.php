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
                                    </div>

                                    <p class="truncate text-sm font-medium text-white">
                                        @if ($source->isUrlSource())
                                            {{ $source->source_url }}
                                        @else
                                            {{ $source->original_name }}
                                        @endif
                                    </p>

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

                                <form
                                    action="{{ route('businesses.sources.destroy', [$business, $source]) }}"
                                    method="POST"
                                    class="shrink-0"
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
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
