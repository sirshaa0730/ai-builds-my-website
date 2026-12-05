<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full antialiased">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', config('app.name', 'AI Builds My Website'))</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full bg-slate-950 text-slate-100 selection:bg-indigo-500/30 selection:text-indigo-200">
        <div class="relative flex min-h-screen flex-col">
            <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
                <div class="absolute -top-40 left-1/2 h-96 w-[44rem] -translate-x-1/2 rounded-full bg-indigo-600/15 blur-3xl"></div>
                <div class="absolute bottom-0 right-0 h-72 w-96 rounded-full bg-cyan-500/10 blur-3xl"></div>
            </div>

            <header class="relative z-10 border-b border-slate-800/80 bg-slate-950/80 backdrop-blur">
                <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                    <a href="{{ route('home') }}" class="flex items-center gap-3 text-sm font-semibold tracking-tight text-white">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-cyan-500 text-xs font-bold text-white shadow-sm shadow-indigo-500/30">
                            AI
                        </span>
                        <span>AI Builds My Website</span>
                    </a>

                    <nav aria-label="Primary" class="flex items-center gap-3">
                        <a
                            href="{{ route('businesses.create') }}"
                            class="inline-flex items-center gap-2 rounded-lg border border-indigo-400/30 bg-indigo-500/15 px-3.5 py-2 text-xs font-medium text-indigo-200 transition hover:border-indigo-400/60 hover:bg-indigo-500/25 hover:text-white"
                        >
                            New Business
                        </a>
                    </nav>
                </div>
            </header>

            <main class="relative z-10 flex-1">
                @yield('content')
            </main>

            <footer class="relative z-10 border-t border-slate-800/80 py-6 text-center text-xs text-slate-500">
                <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                    AI Builds My Website &middot; Business Core Foundation
                </div>
            </footer>
        </div>
    </body>
</html>
