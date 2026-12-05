<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#10052c">

        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'Magicor') }}</title>

        <link rel="icon" type="image/png" href="/images/magicor-logo-small.png">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,800i|orbitron:700,800&display=swap" rel="stylesheet" />

        <x-intro-gate />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="magic-app magic-sky logo-theme castle-theme {{ auth()->user()->isSuperAdmin() ? '' : 'member-panel' }} {{ request()->routeIs('dashboard', 'admin.dashboard', 'admin.users.dashboard') ? 'has-castle' : '' }} font-sans antialiased">
        <x-magic-background />

        <div class="min-h-screen lg:flex">
            @include('layouts.sidebar')

            {{-- Dark overlay behind the sidebar on small screens --}}
            <div data-sidebar-overlay class="fixed inset-0 z-30 hidden bg-black/60 lg:hidden"></div>

            <div class="flex min-w-0 flex-1 flex-col overflow-x-clip max-md:pb-[calc(6rem+env(safe-area-inset-bottom))]">
                <x-mobile-header />
                @include('layouts.navigation')

                {{-- Simulation notice. The admin has it in the footer instead (client 2026-12-04); every page must say it somewhere. --}}
                @unless (auth()->user()->isSuperAdmin())
                <div class="simulation-bar border-b border-gold-400/20 bg-gold-400/10 px-4 py-2 text-center text-xs font-medium text-gold-200 sm:px-6 lg:px-8">
                    <span class="md:hidden">{{ __('SIMULATION ONLY: no real money, all amounts are fictional.') }}</span>
                    <span class="max-md:hidden">{{ __('SIMULATION ONLY — This is a demonstration project. No real deposits, withdrawals, crypto transfers or payouts take place. All amounts are fictional.') }}</span>
                </div>
                @endunless

                @isset($header)
                    <header class="px-4 pt-7 sm:px-6 lg:px-8 [&_h1]:font-orbitron [&_h1]:font-bold [&_h1]:tracking-wide">
                        {{ $header }}
                    </header>
                @endisset

                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    <x-flash-messages />

                    {{ $slot }}
                </main>

                <footer class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1 border-t border-white/10 px-4 py-5 text-center text-xs text-mist-300 sm:px-6 lg:px-8">
                    <span>&copy; {{ date('Y') }} {{ config('app.name', 'Magicor') }} · {{ __('Demonstration MVP — not a financial product.') }}</span>
                    @if (auth()->user()->isSuperAdmin()) <span>{{ __('SIMULATION ONLY: no real money, all amounts are fictional.') }}</span> @endif
                    <button type="button" data-intro-replay class="font-semibold text-gold-300 hover:underline">{{ __('Replay intro') }}</button>
                </footer>
            </div>
        </div>

        <x-bottom-nav />
        <x-copy-toast />

        <x-magic-intro />

        {{-- Livewire brings Alpine, also on pages without a Livewire component --}}
        @livewireScripts
    </body>
</html>
