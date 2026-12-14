{{-- A member's own Activation Fund (client 2026-12-05): 10% of every income and the Circle 15 share. It pays for activating IDs. --}}
@php($member = auth()->user())

<x-app-layout>
    <x-slot name="title">{{ __('Activation Fund') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Activation Fund')" :subtitle="__('10% of every income you receive comes here. Use it to activate your own new ID or another member\'s ID.')" />
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <p class="mb-4 text-sm text-mist-200">{{ __('Need more fund to activate your team\'s IDs?') }} <a href="{{ route('fund-requests.index') }}" class="font-semibold text-gold-300 hover:underline">{{ __('Request a fund from the admin') }}</a></p>

    <div class="mb-5 grid grid-cols-2 gap-3.5 md:mb-7 md:grid-cols-3 md:gap-5">
        <x-stat-card compact class="col-span-2 md:col-span-1" icon="rocket" :label="__('Available balance')" :value="number_format($fund['balance'], 2)" :unit="__('USDT demo')" />
        <x-stat-card compact icon="arrow-down" :label="__('Total received')" :value="number_format($fund['received'], 2)" :unit="__('USDT demo')" />
        <x-stat-card compact icon="arrow-up" :label="__('Total used')" :value="number_format($fund['used'], 2)" :unit="__('USDT demo')" />
    </div>

    <section class="magic-neon mb-5 p-4 sm:p-6 md:mb-7" x-data="{
            id: @js((string) old('user_id', '')), name: '', message: '', ok: false, busy: false,
            async find() {
                this.name = ''; this.message = ''; this.ok = false;
                if (! /^\d+$/.test(this.id)) return;
                this.busy = true;
                try {
                    const r = await fetch(@js(route('activation-fund.lookup')) + '?id=' + this.id, { headers: { Accept: 'application/json' } });
                    const data = await r.json();
                    this.name = data.name ?? '';
                    this.message = data.found ? (data.obstacle ?? '') : data.message;
                    this.ok = data.found && ! data.obstacle;
                } catch { this.message = @js(__('Could not check this ID. Try again.')); }
                this.busy = false;
            } }" x-init="find()">
        <x-spin-border />
        <div class="chart-head"><h2><x-glow-icon name="user-plus" class="h-7 w-7" /> {{ __('Activate an ID') }}</h2></div>

        <form method="POST" action="{{ route('activation-fund.store') }}" data-submit-once class="grid gap-4 md:grid-cols-2 xl:grid-cols-4"
              onsubmit="return confirm(@js(__('Activate this ID with :amount demo USDT? This cannot be undone.', ['amount' => number_format($amount)])))">
            @csrf
            <label class="block">
                <span class="mb-1 block text-sm text-mist-200">{{ __('User ID to activate') }}</span>
                <input type="text" inputmode="numeric" name="user_id" x-model="id" @input.debounce.400ms="find()" required maxlength="10" placeholder="{{ __('e.g. :id', ['id' => $member->id]) }}" class="w-full">
            </label>
            <div>
                <span class="mb-1 block text-sm text-mist-200">{{ __('User name') }}</span>
                <p class="flex min-h-[2.65rem] items-center rounded-lg border border-white/15 bg-black/25 px-3 text-sm" aria-live="polite">
                    <span x-show="busy" class="text-mist-300">{{ __('Checking…') }}</span>
                    <span x-show="! busy && name" x-text="name" class="font-semibold text-white"></span>
                    <span x-show="! busy && ! name" class="text-mist-300">—</span>
                </p>
            </div>
            <label class="block">
                <span class="mb-1 block text-sm text-mist-200">{{ __('Pay from') }}</span>
                <select name="source" class="w-full">
                    <option value="activation" @selected(old('source', 'activation') === 'activation')>{{ __('Activation Fund (:amount)', ['amount' => number_format($fund['balance'], 2)]) }}</option>
                    <option value="wallet" @selected(old('source') === 'wallet')>{{ __('Main Wallet (:amount)', ['amount' => number_format($walletBalance, 2)]) }}</option>
                </select>
            </label>
            <div>
                <span class="mb-1 block text-sm text-mist-200">{{ __('Activation amount') }}</span>
                <p class="flex min-h-[2.65rem] items-center rounded-lg border border-white/15 bg-black/25 px-3 text-sm font-semibold text-white">{{ number_format($amount, 2) }} {{ __('USDT demo') }}</p>
            </div>
            <p x-show="message" x-text="message" role="alert" class="text-sm text-rose-300 md:col-span-2 xl:col-span-3"></p>
            <div class="md:col-span-2 xl:col-span-4">
                <button type="submit" :disabled="! ok" class="gold-pill disabled:cursor-not-allowed disabled:opacity-50" data-busy-label="{{ __('Activating…') }}">{{ __('Confirm Activation') }}</button>
                <p class="mt-2 text-xs text-mist-200">{{ __('The ID joins Circle 1 under its own sponsor, exactly like a normal activation. Only IDs that are not active yet can be activated.') }}</p>
            </div>
        </form>
    </section>

    <div class="magic-panel">
        <x-spin-border />
        <section>
            <h2 class="px-5 pt-5 font-semibold text-white sm:px-6">{{ __('Activation Fund history') }}</h2>
            @include('wallet.partials.ledger', ['isOut' => fn ($entry) => $entry->fromAccount->type === \App\Enums\DemoAccountType::ActivationWallet])
        </section>
    </div>
</x-app-layout>
