<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full antialiased">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>Site Not Found</title>
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-slate-950 px-4 text-slate-100">
        <main class="max-w-md rounded-2xl border border-slate-800 bg-slate-900/70 p-8 text-center shadow-xl">
            <p class="text-xs font-semibold uppercase tracking-wider text-indigo-400">404 &middot; Unavailable</p>
            <h1 class="mt-2 text-2xl font-semibold text-white">Website not found</h1>
            <p class="mt-3 text-sm leading-relaxed text-slate-400">
                This website does not exist or is currently unpublished.
            </p>
        </main>
    </body>
</html>
