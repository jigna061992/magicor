{{-- A member's Circle 1 to 15 eligibility (client 2026-12-05): one activated direct referral, held and released income. --}}
<x-app-layout>
    <x-slot name="title">{{ __('Circle Eligibility') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Circle Eligibility')" :subtitle="__('Circle income needs one activated direct referral. Until then it is held. Then half is your income and half goes to the Club Fund.')" />
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <x-dash-card icon="badge" :title="__('Circle Eligibility')">
        <x-circle-eligibility-table :rows="$eligibility" />
    </x-dash-card>
</x-app-layout>
