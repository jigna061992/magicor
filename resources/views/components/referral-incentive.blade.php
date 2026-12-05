@props(['tab', 'title', 'subtitle'])

{{-- Page frame of the admin's Direct Referral Incentive pages. --}}
<x-app-layout>
    <x-slot name="title">{{ $title }}</x-slot>

    <x-slot name="header">
        <h1 class="text-xl font-semibold text-white">{{ $title }}</h1>
        <p class="mt-1 text-sm text-mist-200">{{ $subtitle }}</p>
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <div class="magic-panel">
        <x-spin-border />
        <x-tabs :items="[
            [__('Runs'), route('admin.referral-incentive.index'), $tab === 'runs'],
            [__('Report'), route('admin.referral-incentive.report'), $tab === 'report'],
            [__('Settings'), route('admin.referral-incentive.settings'), $tab === 'settings'],
        ]" />
        {{ $slot }}
    </div>
</x-app-layout>
