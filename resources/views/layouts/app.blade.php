<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full antialiased">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', config('app.name', 'AI Builds My Website'))</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full bg-[#0B0D12] text-stone-100 selection:bg-amber-200/20 selection:text-amber-100">
        <div class="relative flex min-h-screen flex-col">
            <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
                <div class="absolute -top-48 left-1/2 h-[30rem] w-[52rem] -translate-x-1/2 rounded-full bg-gradient-to-b from-indigo-500/[0.09] via-amber-200/[0.04] to-transparent blur-3xl"></div>
                <div class="absolute bottom-0 right-0 h-80 w-[28rem] rounded-full bg-slate-700/[0.07] blur-3xl"></div>
            </div>

            <header class="relative z-10 border-b border-white/[0.08] bg-[#0B0D12]/85 backdrop-blur-md">
                <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3.5 sm:px-6 lg:px-8">
                    <a href="{{ route('home') }}" class="group flex min-w-0 items-center gap-2.5 text-sm font-semibold tracking-tight text-stone-100 transition hover:text-white">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-white/15 bg-gradient-to-br from-[#F5F2EB] to-stone-300 text-[11px] font-bold tracking-wider text-[#0B0D12] shadow-sm transition group-hover:scale-[1.03]">
                            AI
                        </span>
                        <span class="truncate">AI Builds My Website</span>
                    </a>

                    <nav aria-label="Primary" class="flex shrink-0 items-center gap-2 sm:gap-3">
                        <a
                            href="{{ route('projects.index') }}"
                            class="whitespace-nowrap rounded-lg px-2.5 py-1.5 text-xs font-medium transition sm:px-3 {{ request()->routeIs('projects.*') ? 'bg-white/[0.09] text-white' : 'text-stone-300 hover:bg-white/[0.05] hover:text-white' }}"
                        >
                            My Projects
                        </a>
                        <a
                            href="{{ route('businesses.create') }}"
                            class="inline-flex shrink-0 whitespace-nowrap items-center rounded-lg border border-white/15 bg-white/[0.04] px-3 py-1.5 text-xs font-medium text-stone-200 transition hover:border-white/30 hover:bg-white/[0.09] hover:text-white sm:px-3.5"
                        >
                            New Business
                        </a>
                    </nav>
                </div>
            </header>

            <main class="relative z-10 flex-1">
                @yield('content')
            </main>

            <footer class="relative z-10 border-t border-white/[0.07] py-6 text-center text-xs text-stone-500">
                <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 sm:flex-row sm:px-6 lg:px-8">
                    <span>AI Builds My Website</span>
                    <span>Evidence-grounded business websites &middot; Built around verified facts</span>
                </div>
            </footer>
        </div>
    </body>
</html>
