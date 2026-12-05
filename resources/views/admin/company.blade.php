<x-app-layout>
    <x-slot name="title">{{ __('Company Account') }}</x-slot>

    <x-slot name="header">
        <h1 class="text-xl font-semibold text-white">{{ __('Company Account') }}</h1>
        <p class="mt-1 text-sm text-mist-300">{{ __('The platform\'s own ledger. It receives an amount when a rule needs a sponsor who does not exist, and :percent% of the Club Fund.', ['percent' => config('magicor.company_account_percent')]) }}</p>
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <x-fund-tabs class="mb-5 md:mb-7" tab="company" />

    @php($balanced = $systems['circulation'] == 0 && $systems['magic_table'] == 0)
    <div class="mb-5 grid grid-cols-2 gap-3 md:mb-7 md:gap-6 lg:grid-cols-5">
        <x-stat-card compact class="col-span-2 lg:col-span-1" icon="home" :label="__('Company Account')" :value="number_format($balance, 2)" :hint="__('Total received')" />
        <x-stat-card compact icon="coins" :label="__('Club Fund')" :value="number_format($systems['club_fund'], 2)" :hint="__('Collected, less what was shared out')" />
        <x-stat-card compact icon="user-plus" :label="__('Activation Fund')" :value="number_format($systems['activation_fund'], 2)" :hint="__('Spending rule not confirmed')" />
        <x-stat-card compact icon="clock" :label="__('Rule pending')" :value="number_format($systems['pending_rules'], 2)" :hint="__('Waits for your answers')" />
        <x-stat-card compact :icon="$balanced ? 'check' : 'alert'" :tone="$balanced ? 'green' : 'red'" :label="__('Balance check')" :value="number_format($systems['circulation'] + $systems['magic_table'], 2)" :hint="$balanced ? __('Ledger balances') : __('Ledger does NOT balance')" />
    </div>

    <div class="divide-y divide-white/10 magic-panel">
        <x-spin-border />
        <section class="p-5 sm:p-6">
            <form method="POST" action="{{ route('admin.company.share') }}" class="flex flex-wrap items-center gap-3" data-submit-once>
                @csrf
                <button type="submit" onclick="return confirm(@js(__('Move the share of all new Club Fund money up to yesterday now? Demo credits only.')))" class="min-h-[2.5rem] rounded-lg bg-gold-400 px-4 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Move :percent% of the Club Fund now', ['percent' => config('magicor.company_account_percent')]) }}</button>
                <p class="text-xs text-mist-200">{{ __('Happens by itself every night at 00:25 India time.') }}</p>
            </form>
        </section>

        <section>
            <h2 class="px-5 pt-5 font-semibold text-white sm:px-6">{{ __('Company ledger') }}</h2>
            @include('wallet.partials.ledger', ['isOut' => fn ($entry) => $entry->toAccount->type !== \App\Enums\DemoAccountType::Company])
        </section>
    </div>
</x-app-layout>
