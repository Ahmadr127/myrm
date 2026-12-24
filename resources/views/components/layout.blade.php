@props(['title' => 'RS AZRA Bogor'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('images/azra-icon.svg') }}">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-page font-sans text-slate-900 antialiased">
        <header class="w-full bg-white">
            <div class="flex h-16 items-center px-4 sm:h-[72px] sm:px-8">
                <a href="{{ route('medical-record-search.index') }}" class="inline-flex items-center" aria-label="RS AZRA Bogor">
                    <img
                        src="{{ asset('images/azra-logo.png') }}"
                        alt="RS AZRA Bogor"
                        width="945"
                        height="422"
                        class="h-10 w-auto sm:h-11"
                    >
                </a>
            </div>

            <div class="flex h-[3px] w-full" aria-hidden="true">
                <span class="h-full flex-1 bg-azra-teal"></span>
                <span class="h-full flex-[2] bg-azra"></span>
                <span class="h-full flex-1 bg-azra-light"></span>
            </div>
        </header>

        <main {{ $attributes->merge(['class' => 'flex w-full flex-1 flex-col items-center px-4 py-8 sm:px-6 sm:py-10']) }}>
            {{ $slot }}
        </main>
    </body>
</html>
