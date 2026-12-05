<x-app-layout>
    <x-slot name="title">{{ __('Demo Wallet') }}</x-slot>

    <x-slot name="header">
        <h1 class="text-xl font-semibold text-white">{{ __('Demo Wallet') }}</h1>
        <p class="mt-1 text-sm text-mist-300">{{ __('Simulated credits from your circle positions. They cannot be withdrawn or exchanged.') }}</p>
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <div class="mb-5 grid grid-cols-2 gap-3 md:mb-7 md:grid-cols-3 md:gap-6 lg:grid-cols-5">
        @foreach ([
            ['balance', 'wallet', __('Total Demo Credits'), __('What you have now')],
            ['received', 'arrow-down', __('Total Received'), __('All income together')],
            ['held', 'lock', __('Held for upgrade'), __('Pays for your next circle. Not part of the total.')],
            ['circle', 'circle', __('Circle Income'), __('Includes the returned joining amount.')],
            ['table', 'table', __('Magic Table Income'), __('From position 3 of your Magic Tables.')],
            ['referral', 'user-plus', __('Referral Income'), __('Direct Referral Incentive from the Club Fund.')],
            ['value_back', 'gift', __('Value Back Bonus'), __('From the Club Fund, for every member.')],
            ['royalty', 'crown', __('Royalty'), __('Weekly, for Circle 5 and 10.')],
            ['salary', 'chart', __('Salary'), __('Monthly, for a large team.')],
        ] as [$key, $icon, $label, $hint])
            <x-stat-card compact :class="$key === 'balance' ? 'col-span-2 md:col-span-1 lg:col-span-2' : ''" :icon="$icon" :label="$label" :value="number_format($summary[$key], 2)" :hint="$hint" />
        @endforeach
    </div>

    <div class="magic-panel">
        <x-spin-border />
        <section>
            <h2 class="px-5 pt-5 font-semibold text-white sm:px-6">{{ __('Transactions') }}</h2>
            @include('wallet.partials.ledger', ['isOut' => fn ($entry) => $entry->toAccount->user_id !== auth()->id()])
        </section>
    </div>
</x-app-layout>
