{{-- $fixed: the page fills the screen and never scrolls (login and register, client 2026-12-05). --}}
@props(['title' => null, 'fixed' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title ? $title.' · ' : '' }}MAGICOR</title>

        <link rel="icon" type="image/png" href="/images/magicor-logo-small.png">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=orbitron:700,800|space-grotesk:400,500,600,700&display=swap" rel="stylesheet" />

        <x-intro-gate />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body @class(['magic-scene font-grotesk text-white antialiased', 'h-[100dvh] overflow-hidden' => $fixed])>
        <div @class(['flex flex-col overflow-x-clip', 'h-[100dvh]' => $fixed, 'min-h-screen' => ! $fixed])>
            <p class="shrink-0 border-b border-amber-300/20 bg-[#1b1030]/80 px-4 py-2 text-center text-xs font-medium text-amber-200">
                <span class="sm:hidden">{{ __('SIMULATION ONLY: no real money.') }}</span><span class="max-sm:hidden">{{ __('SIMULATION ONLY. This is a demonstration project: no real deposits, withdrawals, crypto transfers or payouts.') }}</span>
            </p>

            {{ $slot }}

            @unless ($fixed) <p class="pb-5 text-center"><button type="button" data-intro-replay class="rounded text-sm font-semibold text-gold-200 hover:underline">{{ __('Replay intro') }}</button></p> @endunless
        </div>

        <x-magic-intro />
    </body>
</html>
