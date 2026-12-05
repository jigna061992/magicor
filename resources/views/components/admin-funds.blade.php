@props(['summary', 'tab', 'title', 'subtitle'])

{{-- Page frame for the platform's ledger and Club Fund. --}}
<x-app-layout>
    <x-slot name="title">{{ $title }}</x-slot>

    <x-slot name="header">
        <h1 class="text-xl font-semibold text-white">{{ $title }}</h1>
        <p class="mt-1 text-sm text-mist-200">{{ $subtitle }}</p>
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <x-fund-tabs class="mb-5 md:mb-7" :tab="$tab" />
    <x-platform-funds class="mb-5 md:mb-7" :summary="$summary" />

    <div class="divide-y divide-white/10 magic-panel">
        <x-spin-border />
        {{ $slot }}
    </div>
</x-app-layout>
