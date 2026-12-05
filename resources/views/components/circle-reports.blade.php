@props(['tab', 'title', 'subtitle'])

{{-- Page frame of the admin's circle reports. --}}
<x-app-layout>
    <x-slot name="title">{{ $title }}</x-slot>

    <x-slot name="header">
        <h1 class="text-xl font-semibold text-white">{{ $title }}</h1>
        <p class="mt-1 text-sm text-mist-200">{{ $subtitle }}</p>
    </x-slot>

    <div class="magic-panel">
        <x-spin-border />
        <x-tabs :items="[
            [__('Overview'), route('admin.reports.index'), $tab === 'overview'],
            [__('Placement audit'), route('admin.reports.placements'), $tab === 'placements'],
            [__('Waiting'), route('admin.reports.placements', ['status' => 'waiting']), $tab === 'waiting'],
            [__('Upgrades'), route('admin.reports.upgrades'), $tab === 'upgrades'],
        ]" />
        {{ $slot }}
    </div>
</x-app-layout>
