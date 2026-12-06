<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full antialiased">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ \Illuminate\Support\Str::limit($metaDescription, 160) }}">
        <meta name="robots" content="index, follow">

        <title>{{ $website->title }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full antialiased">
        <main class="@container">
            @include('website.partials.renderer', [
                'website' => $website,
                'visibleSections' => $visibleSections,
                'themeTokens' => $themeTokens,
                'layoutRegistry' => $layoutRegistry,
                'navigation' => $navigation,
                'payloadValidator' => $payloadValidator,
                'visualIdentity' => $visualIdentity,
                'isPublicView' => true,
            ])
        </main>
    </body>
</html>
