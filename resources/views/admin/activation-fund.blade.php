{{-- Every member's Activation Fund together: what came in (10% of incomes, Circle 15, admin funds) and which IDs it activated. --}}
<x-app-layout>
    <x-slot name="title">{{ __('Activation Fund') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Activation Fund')" :subtitle="__('The members\' own Activation Funds: 10% of every income, the Circle 15 share and funds given by the admin. Members use them to activate IDs.')" />
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <x-tab-card class="mb-5 md:mb-7" :items="[
        [__('Give fund & requests'), route('admin.fund-transfers.index'), false],
        [__('History'), route('admin.activation-fund'), true],
    ]" />

    <div class="mb-5 grid grid-cols-2 gap-3.5 md:mb-7 md:grid-cols-3 md:gap-5">
        <x-stat-card compact class="col-span-2 md:col-span-1" icon="rocket" :label="__('Available in all funds')" :value="number_format($totals['activation_balance'], 2)" :unit="__('USDT demo')" />
        <x-stat-card compact icon="arrow-down" :label="__('Total received')" :value="number_format($totals['activation_received'], 2)" :unit="__('USDT demo')" />
        <x-stat-card compact icon="arrow-up" :label="__('Total used for activations')" :value="number_format($totals['activation_used'], 2)" :unit="__('USDT demo')" />
    </div>

    <p class="mb-5 text-sm text-mist-200">{{ __('The platform\'s own Activation Fund (position 2 of every Magic Table) is separate and unchanged: see Fund Flow.') }}</p>

    <div class="magic-panel">
        <x-spin-border />
        <section>
            <h2 class="px-5 pt-5 font-semibold text-white sm:px-6">{{ __('Activation history') }}</h2>
            @include('wallet.partials.ledger', ['isOut' => fn ($entry) => $entry->fromAccount->type === \App\Enums\DemoAccountType::ActivationWallet, 'searchable' => true])
        </section>
    </div>
</x-app-layout>