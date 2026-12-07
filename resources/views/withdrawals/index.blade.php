{{-- Demo withdrawal (client 2026-12-07): all income waits here. Of every withdrawal 50% goes to the Club Fund; the other half is split 5% Company, 10% Activation Fund, 85% to the member. Circle N income needs N activated directs. Nothing is sent. --}}
@php $usdt = __('USDT demo'); @endphp

<x-app-layout>
    <x-slot name="title">{{ __('Withdraw') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Withdraw')" :subtitle="__('Your income, and what a withdrawal sends where. SIMULATION ONLY: no real USDT is sent to any wallet.')" />
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <div class="mb-5 grid grid-cols-2 gap-3.5 md:mb-7 md:gap-5 lg:grid-cols-4">
        <x-stat-card compact icon="coins" :label="__('Pending income')" :value="number_format((float) $income['pending'], 2)" :unit="$usdt" :hint="__('All your income, waiting here')" />
        <x-stat-card compact icon="bank" :label="__('On hold')" :value="number_format((float) $income['on_hold'], 2)" :unit="$usdt" :hint="__('Circle income that needs more direct referrals')" />
        <x-stat-card compact icon="rocket" :label="__('Activation Fund')" :value="number_format($wallet['activation_balance'], 2)" :unit="$usdt" :hint="__('Your own Activation Fund balance')" />
        <x-stat-card compact icon="check" :label="__('Available to withdraw')" :value="number_format((float) $income['withdrawable'], 2)" :unit="$usdt" :hint="__('You have :n activated direct referrals', ['n' => $income['directs']])" />
    </div>

    @php
        $bySource = collect($income['sources'])->keyBy('source');
        $card = fn (string $source, string $label) => $bySource->get($source) ?? [
            'source' => $source, 'label' => $label, 'earned' => '0.00', 'withdrawn' => '0.00', 'pending' => '0.00', 'withdrawable' => '0.00',
            'eligible' => true, 'directs_needed' => str_starts_with($source, 'circle:') ? (int) substr($source, 7) : 0,
        ];
        $groups = [
            [__('Bonus income'), collect([
                ['direct_referral_incentive', __('Direct Referral Incentive')], ['value_back_bonus', __('Value Back Bonus')],
                ['royalty', __('Royalty')], ['salary', __('Salary')],
            ])->map(fn ($b) => $card($b[0], $b[1]))],
        ];
        $held = collect($income['sources'])->filter(fn ($s) => ! $s['eligible'] && bccomp($s['pending'], '0', 2) > 0);
    @endphp

    @if ($held->isNotEmpty())
        <div role="alert" class="mb-5 rounded-xl border border-amber-300/40 bg-amber-400/10 px-4 py-3 text-sm text-amber-200 md:mb-7">
            {{ __('Refer members first. Circle N income can be withdrawn only when you have N activated direct referrals. You have :have now.', ['have' => $income['directs']]) }}
            <span class="font-semibold">{{ $held->map(fn ($s) => $s['label'].' ('.__('needs :n', ['n' => $s['directs_needed']]).')')->implode(', ') }}</span>
        </div>
    @endif

    <section class="mb-5 md:mb-7">
        <p class="mb-3 text-xs text-mist-300">{{ __('Nothing is taken from your income until you withdraw. When you withdraw circle or Magic Table income, 50% goes to the Club Fund and the other 50% is split 5% Company, 10% your Activation Fund and 85% to you. Bonuses can be withdrawn at any time.') }}</p>
        @foreach ($groups as [$title, $items])
            <h2 class="mb-2 mt-5 font-semibold text-white">{{ $title }}</h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                @foreach ($items as $row)
                    @php $onHold = ! $row['eligible'] && bccomp($row['pending'], '0', 2) > 0; @endphp
                    <div class="magic-panel p-4 {{ $onHold ? 'ring-1 ring-amber-300/50' : '' }}">
                        <div class="text-sm font-semibold text-white">{{ $row['label'] }}</div>
                        <div class="mt-1 text-2xl font-bold tabular-nums {{ $onHold ? 'text-amber-300' : 'text-white' }}">{{ number_format((float) $row['pending'], 2) }} <small class="text-[11px] font-semibold text-gold-200">{{ $usdt }}</small></div>
                        <div class="mt-1 text-xs text-mist-300">{{ __('Earned :e · Withdrawn :w', ['e' => number_format((float) $row['earned'], 2), 'w' => number_format((float) $row['withdrawn'], 2)]) }}</div>
                        @if ($onHold)
                            <div class="mt-2 text-xs font-semibold text-amber-300">{{ __('On hold: needs :n activated directs, you have :have. Refer members first.', ['n' => $row['directs_needed'], 'have' => $income['directs']]) }}</div>
                        @elseif (bccomp($row['pending'], '0', 2) > 0)
                            <div class="mt-2 text-xs font-semibold text-emerald-300">{{ __('Can be withdrawn') }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach
    </section>

    
<section class="magic-neon mb-5 p-4 sm:p-6 md:mb-7"
         x-data="{
            amount: @js(old('amount', number_format((float) $income['withdrawable'], 2, '.', ''))),
            max: {{ (float) $income['withdrawable'] }},
            bonusClub: {{ (int) config('magicor.withdrawal.bonus_club_percent', 0) }},
            showBreakdown: false,

            sources: @js(collect($income['sources'])->map(fn ($s) => [
                'income' => str_contains($s['source'], ':'),
                'w' => (int) round((float) $s['withdrawable'] * 100)
            ])->values()),

            cents(v) {
                return Math.round(v * 100);
            },

            get gross() {
                const v = parseFloat(this.amount);
                return isNaN(v) ? 0 : this.cents(v);
            },

            get fromIncome() {
                let left = this.gross;
                let sum = 0;

                for (const s of this.sources) {
                    const t = Math.min(left, s.w);
                    if (s.income) sum += t;
                    left -= t;
                }

                return sum;
            },

            part(gross, pct) {
                const rest = Math.floor(gross * (100 - pct) / 100);
                const company = Math.floor(rest * 5 / 100 + 0.5);
                const activation = Math.floor(rest * 10 / 100 + 0.5);

                return {
                    club: gross - rest,
                    company,
                    activation,
                    net: rest - company - activation
                };
            },

            get a() {
                return this.part(this.fromIncome, 50);
            },

            get b() {
                return this.part(this.gross - this.fromIncome, this.bonusClub);
            },

            get club() {
                return this.a.club + this.b.club;
            },

            get company() {
                return this.a.company + this.b.company;
            },

            get activation() {
                return this.a.activation + this.b.activation;
            },

            get net() {
                return this.a.net + this.b.net;
            },

            show(c) {
                return (c / 100).toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            },

            get valid() {
                return this.gross > 0 &&
                       this.gross <= this.cents(this.max);
            }
         }">

    <x-spin-border />

    <div class="chart-head">
        <h2>
            <x-glow-icon name="arrow-up" tone="green" class="h-7 w-7" />
            {{ __('Withdraw from your Main Wallet') }}
        </h2>
    </div>

    @if ((float) $income['withdrawable'] <= 0)

        <p class="text-sm text-mist-200">
            {{ __('There is no income that can be withdrawn now.') }}
        </p>

    @else

        <form method="POST"
              action="{{ route('withdrawals.store') }}"
              data-submit-once
              class="grid gap-5 lg:grid-cols-[minmax(0,22rem)_1fr]">

            @csrf

            {{-- Amount Input --}}
            <div>

                <label for="amount"
                       class="mb-1 block text-sm text-mist-200">

                    {{ __('Amount (up to :max)', [
                        'max' => number_format((float) $income['withdrawable'], 2)
                    ]) }}

                </label>

                <div class="flex gap-2">

                    <input
                        id="amount"
                        name="amount"
                        type="text"
                        inputmode="decimal"
                        x-model="amount"
                        @input="showBreakdown = false"
                        required
                        class="w-full"
                        @error('amount') aria-invalid="true" @enderror
                    >

                    <button
                        type="button"
                        @click="amount = max.toFixed(2); showBreakdown = false"
                        class="chart-select">

                        {{ __('All') }}

                    </button>

                </div>

                @error('amount')
                    <p role="alert" class="mt-1 text-sm text-rose-300">
                        {{ $message }}
                    </p>
                @enderror

                <p x-show="!valid && amount !== ''"
                   class="mt-1 text-sm text-rose-300">

                    {{ __('Enter an amount between 0.01 and :max.', [
                        'max' => number_format((float) $income['withdrawable'], 2)
                    ]) }}

                </p>

                {{-- First Button --}}
                <button
                    type="button"
                    @click="showBreakdown = true"
                    :disabled="!valid"
                    class="gold-pill mt-4 disabled:cursor-not-allowed disabled:opacity-50">

                    {{ __('Withdraw') }}

                </button>

            </div>

            {{-- Confirmation Breakdown --}}
            <div
                x-show="showBreakdown"
                x-transition
                x-cloak
                class="rounded-xl border border-gold-300/30 bg-black/30 p-4 sm:p-5"
                aria-live="polite">

                <div class="mb-4">

                    <h3 class="text-base font-bold text-gold-200">
                        {{ __('Withdrawal Confirmation') }}
                    </h3>

                    <p class="mt-1 text-xs text-mist-300">
                        {{ __('Please review your withdrawal breakdown before confirming.') }}
                    </p>

                </div>

                <dl class="grid gap-3 text-sm">

                    {{-- Amount --}}
                    <div class="flex justify-between gap-3">
                        <dt class="text-mist-200">
                            {{ __('Withdrawal Amount') }}
                        </dt>

                        <dd class="font-bold tabular-nums text-white"
                            x-text="show(gross)">
                        </dd>
                    </div>

                    {{-- Club Fund --}}
                    <div class="flex justify-between gap-3">
                        <dt class="text-mist-200">
                            {{ __('Club Fund (50%)') }}
                        </dt>

                        <dd class="font-bold tabular-nums text-rose-300">
                            − <span x-text="show(club)"></span>
                        </dd>
                    </div>

                    {{-- Company --}}
                    <div class="flex justify-between gap-3">
                        <dt class="text-mist-200">
                            {{ __('Company Account (5%)') }}
                        </dt>

                        <dd class="font-bold tabular-nums text-rose-300">
                            − <span x-text="show(company)"></span>
                        </dd>
                    </div>

                    {{-- Activation Fund --}}
                    <div class="flex justify-between gap-3">
                        <dt class="text-mist-200">
                            {{ __('Your Activation Fund (10%)') }}
                        </dt>

                        <dd class="font-bold tabular-nums text-rose-300">
                            − <span x-text="show(activation)"></span>
                        </dd>
                    </div>

                    {{-- Net Amount --}}
                    <div class="flex justify-between gap-3 border-t border-white/15 pt-3">

                        <dt class="font-semibold text-white">
                            {{ __('You Receive (Net Amount)') }}
                        </dt>

                        <dd class="text-xl font-bold tabular-nums text-[#6dff7c]"
                            x-text="show(net)">
                        </dd>

                    </div>

                </dl>

                {{-- Demo Notice --}}
                <div class="mt-4 rounded-lg border border-gold-300/20 bg-gold-300/5 p-3">

                    <p class="text-xs text-gold-200">
                        {{ __('DEMO CREDITS – NOT REAL USDT. Nothing is sent to your wallet address.') }}
                    </p>

                </div>

                {{-- Confirmation Buttons --}}
                <div class="mt-5 flex flex-wrap gap-3">

                    <button
                        type="submit"
                        :disabled="!valid"
                        class="gold-pill disabled:opacity-50"
                        data-busy-label="{{ __('Please wait…') }}">

                        {{ __('Confirm & Withdraw') }}

                    </button>

                    <button
                        type="button"
                        @click="showBreakdown = false"
                        class="chart-select">

                        {{ __('Cancel') }}

                    </button>

                </div>

            </div>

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
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-white/5 text-xs font-bold uppercase tracking-wide">
                        <tr>@foreach ([__('Reference'), __('Date'), __('Amount'), __('Club Fund'), __('Company 5%'), __('Activation Fund 10%'), __('You received'), __('Status')] as $heading) <th scope="col" class="px-3 py-2.5 first:pl-6">{{ $heading }}</th> @endforeach</tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        @foreach ($withdrawals as $withdrawal)
                            <tr>
                                <td class="py-2.5 pl-6 pr-3 font-mono text-white">{{ $withdrawal->reference() }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-mist-100">{{ $withdrawal->created_at->format('d M Y, H:i') }}</td>
                                @foreach (['amount', 'club_share', 'company_fee', 'activation_share', 'net_amount'] as $key) <td class="px-3 py-2.5 tabular-nums text-white">{{ $withdrawal->{$key} }}</td> @endforeach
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