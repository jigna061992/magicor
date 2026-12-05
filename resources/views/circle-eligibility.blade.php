{{-- A member's 15 circles and the directs each needs (client 2026-12-05). Own page, moved off the dashboard. --}}
<x-app-layout>
    <x-slot name="title">{{ __('Circle Eligibility') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Circle Eligibility')" :subtitle="__('Circle N pays its income when you have N activated direct referrals: Circle 3 needs 3, Circle 15 needs 15.')" />
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <div class="mb-5 grid grid-cols-2 gap-3.5 md:mb-7 md:grid-cols-4 md:gap-5">
        <x-stat-card compact icon="users" :label="__('Your activated directs')" :value="$directs" />
        <x-stat-card compact icon="badge" :label="__('Circles eligible')" :value="__(':n of 15', ['n' => $rows->where('status', '!=', \App\Services\Circle\CircleIncomeReportService::NOT_ELIGIBLE)->count()])" />
        <x-stat-card compact icon="lock" :label="__('Income on hold')" :value="number_format($rows->sum('held'), 2)" :unit="__('USDT demo')" />
        <x-stat-card compact icon="check" :label="__('Income released')" :value="number_format($rows->sum('released'), 2)" :unit="__('USDT demo')" />
    </div>

    <section class="magic-neon p-4 sm:p-6">
        <x-spin-border />
        <p class="mb-3 text-sm text-mist-200">{{ __('Until a circle has enough directs, its income is held. When the number is reached, the held income is released once: half is your income and half goes to the Club Fund. A circle that qualified stays qualified.') }}</p>
        <x-circle-eligibility-table :rows="$rows" />
    </section>
</x-app-layout>
