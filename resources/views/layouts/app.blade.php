<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Cartify') }}</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700;fraunces:600,700&display=swap" rel="stylesheet" />

        @livewireStyles

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-[color:var(--app-ink)]">
        <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
            <div class="absolute inset-x-0 top-[-18rem] h-[30rem] bg-[radial-gradient(circle_at_top,rgba(37,99,235,0.22),transparent_58%)]"></div>
            <div class="absolute right-[-6rem] top-[20%] h-[26rem] w-[26rem] rounded-full bg-[radial-gradient(circle,rgba(147,197,253,0.24),transparent_68%)] blur-3xl"></div>
            <div class="absolute bottom-[-8rem] left-[-4rem] h-[24rem] w-[24rem] rounded-full bg-[radial-gradient(circle,rgba(96,165,250,0.18),transparent_70%)] blur-3xl"></div>
        </div>
        <div class="min-h-screen">
            <livewire:layout.navigation />

            <!-- Page Heading -->
            @if (isset($header))
                <header class="bg-transparent">
                    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
                        <div class="rounded-[26px] bg-[linear-gradient(180deg,rgba(255,255,255,0.92),rgba(238,245,255,0.84))] px-5 py-5 shadow-[0_18px_42px_rgba(17,56,110,0.08)] backdrop-blur-sm sm:rounded-[30px] sm:px-8 sm:py-7">
                            {{ $header }}
                        </div>
                    </div>
                </header>
            @endif

            <!-- Page Content -->
            <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                {{ $slot }}
            </main>
        </div>
        @livewireScripts
        @include('partials.toast-notifications')
        @include('partials.error-overlay')
        @stack('scripts')
    </body>
</html>
