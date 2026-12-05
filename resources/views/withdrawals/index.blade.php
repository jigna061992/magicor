{{-- Demo withdrawal (client 2026-12-05): of every withdrawal 5% goes to the Company Account, 10% to the member's Activation Fund, 85% to the member. Nothing is sent. --}}
@php($usdt = __('USDT demo'))

<x-app-layout>
    <x-slot name="title">{{ __('Withdraw') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Withdraw')" :subtitle="__('Your income, and what a withdrawal sends where. SIMULATION ONLY: no real USDT is sent to any wallet.')" />
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <div class="mb-5 grid grid-cols-2 gap-3.5 md:mb-7 md:gap-5 lg:grid-cols-4">
        <x-stat-card compact icon="coins" :label="__('Total income')" :value="number_format($wallet['received'], 2)" :unit="$usdt" :hint="__('Everything you received')" />
        <x-stat-card compact icon="bank" :label="__('Company 5%')" :value="number_format($wallet['company_fee'], 2)" :unit="$usdt" :hint="__('Taken from your withdrawals')" />
        <x-stat-card compact icon="rocket" :label="__('Activation Fund 10%')" :value="number_format($wallet['activation_share'], 2)" :unit="$usdt" :hint="__('Moved to your Activation Fund')" />
        <x-stat-card compact icon="check" :label="__('Available to withdraw')" :value="number_format($wallet['available'], 2)" :unit="$usdt" :hint="__('Income not withdrawn yet')" />
    </div>

    <section class="magic-neon mb-5 p-4 sm:p-6 md:mb-7"
             x-data="{
                amount: @js(old('amount', number_format($wallet['available'], 2, '.', ''))), max: {{ $wallet['available'] }},
                cents(v) { return Math.round(v * 100) },
                get gross() { const v = parseFloat(this.amount); return isNaN(v) ? 0 : this.cents(v) },
                get company() { return Math.round(this.gross * 5 / 100) },
                get activation() { return Math.round(this.gross * 10 / 100) },
                get net() { return this.gross - this.company - this.activation },
                show(c) { return (c / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) },
                get valid() { return this.gross > 0 && this.gross <= this.cents(this.max) }
             }">
        <x-spin-border />
        <div class="chart-head"><h2><x-glow-icon name="arrow-up" tone="green" class="h-7 w-7" /> {{ __('Withdraw from your Main Wallet') }}</h2></div>

        @if ($wallet['available'] <= 0)
            <p class="text-sm text-mist-200">{{ __('There is no income to withdraw yet.') }}</p>
        @else
            <form method="POST" action="{{ route('withdrawals.store') }}" data-submit-once class="grid gap-5 lg:grid-cols-[minmax(0,22rem)_1fr]"
                  onsubmit="return confirm(@js(__('Withdraw this amount? 5% goes to the Company Account and 10% to your Activation Fund. Demo only.')))">
                @csrf
                <div>
                    <label for="amount" class="mb-1 block text-sm text-mist-200">{{ __('Amount (up to :max)', ['max' => number_format($wallet['available'], 2)]) }}</label>
                    <div class="flex gap-2">
                        <input id="amount" name="amount" type="text" inputmode="decimal" x-model="amount" required class="w-full" @error('amount') aria-invalid="true" @enderror>
                        <button type="button" @click="amount = max.toFixed(2)" class="chart-select">{{ __('All') }}</button>
                    </div>
                    @error('amount') <p role="alert" class="mt-1 text-sm text-rose-300">{{ $message }}</p> @enderror
                    <p x-show="! valid && amount !== ''" class="mt-1 text-sm text-rose-300">{{ __('Enter an amount between 0.01 and :max.', ['max' => number_format($wallet['available'], 2)]) }}</p>
                    <button type="submit" :disabled="! valid" class="gold-pill mt-4 disabled:cursor-not-allowed disabled:opacity-50" data-busy-label="{{ __('Please wait…') }}">{{ __('Withdraw') }}</button>
                </div>

                <dl class="grid gap-2 rounded-xl bg-black/25 p-4 text-sm" aria-live="polite">
                    <div class="flex justify-between gap-3"><dt class="text-mist-200">{{ __('Amount') }}</dt><dd class="font-bold tabular-nums text-white" x-text="show(gross)"></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-mist-200">{{ __('Company Account 5%') }}</dt><dd class="font-bold tabular-nums text-rose-300">− <span x-text="show(company)"></span></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-mist-200">{{ __('Your Activation Fund 10%') }}</dt><dd class="font-bold tabular-nums text-rose-300">− <span x-text="show(activation)"></span></dd></div>
                    <div class="flex justify-between gap-3 border-t border-white/15 pt-2"><dt class="font-semibold text-white">{{ __('You receive 85%') }}</dt><dd class="text-lg font-bold tabular-nums text-[#6dff7c]" x-text="show(net)"></dd></div>
                    <p class="text-xs text-gold-200">{{ __('DEMO CREDITS – NOT REAL USDT. Nothing is sent to your wallet address.') }}</p>
                </dl>
            </form>
        @endif
    </section>

    <section class="magic-panel">
        <x-spin-border />
        <h2 class="px-5 pt-5 font-semibold text-white sm:px-6">{{ __('Your withdrawals') }}</h2>
        @if ($withdrawals->isEmpty())
            <p class="px-6 py-8 text-sm text-mist-300">{{ __('No withdrawals yet.') }}</p>
        @else
            <x-scroll-hint />
            <div class="magic-scroll mt-3 overflow-x-auto border-t border-white/10">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-white/5 text-xs font-bold uppercase tracking-wide">
                        <tr>@foreach ([__('Reference'), __('Date'), __('Amount'), __('Company 5%'), __('Activation Fund 10%'), __('You received'), __('Status')] as $heading) <th scope="col" class="px-3 py-2.5 first:pl-6">{{ $heading }}</th> @endforeach</tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        @foreach ($withdrawals as $withdrawal)
                            <tr>
                                <td class="py-2.5 pl-6 pr-3 font-mono text-white">{{ $withdrawal->reference() }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-mist-100">{{ $withdrawal->created_at->format('d M Y, H:i') }}</td>
                                @foreach (['amount', 'company_fee', 'activation_share', 'net_amount'] as $key) <td class="px-3 py-2.5 tabular-nums text-white">{{ $withdrawal->{$key} }}</td> @endforeach
                                <td class="px-3 py-2.5 text-emerald-300">{{ __('Completed (demo)') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4">{{ $withdrawals->links() }}</div>
        @endif
    </section>
</x-app-layout>
