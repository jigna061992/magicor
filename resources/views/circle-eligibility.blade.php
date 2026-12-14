{{--
    A member's 15 circles (client 2026-12-11). Circle N income waits in the Main Wallet and can be withdrawn once the member
    has N activated direct referrals. On withdrawal 50% goes to the Club Fund and 50% is the member's (of it 5% Company,
    10% own Activation Fund, 85% to the member). Data: WithdrawableIncomeService::circles(). SIMULATION ONLY.
--}}
@use('App\Services\Wallet\WithdrawableIncomeService', 'Income')
@php
$rows = collect($rows);
$usdt = __('USDT demo');
$tones = [
    Income::NO_INCOME => 'bg-white/10 text-mist-200',
    Income::ON_HOLD => 'bg-gold-400/15 text-gold-200',
    Income::WITHDRAWABLE => 'bg-emerald-500/15 text-emerald-200',
    Income::WITHDRAWN => 'bg-sky-500/15 text-sky-200',
];
$money = fn (string $amount) => (float) $amount > 0 ? number_format((float) $amount, 2) : '—';
$sum = fn (string $key, ?callable $where = null) => $rows->filter($where ?? fn () => true)->sum(fn ($row) => (float) $row[$key]);
@endphp

<x-app-layout>
    <x-slot name="title">{{ __('Circle Eligibility') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Circle Eligibility')" :subtitle="__('Circle N income can be withdrawn when you have N activated direct referrals: Circle 2 needs 2, Circle 15 needs 15.')" />
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <div class="mb-5 grid grid-cols-2 gap-3.5 md:mb-7 md:grid-cols-4 md:gap-5">
        <x-stat-card compact icon="users" :label="__('Your activated directs')" :value="$directs" />
        <x-stat-card compact icon="badge" :label="__('Circles you qualify for')" :value="__(':n of 15', ['n' => min($directs, 15)])" />
        <x-stat-card compact icon="lock" :label="__('Circle income on hold')" :value="number_format($sum('pending', fn ($r) => ! $r['eligible']), 2)" :unit="$usdt" />
        <x-stat-card compact icon="check" :label="__('Circle income withdrawable')" :value="number_format($sum('withdrawable'), 2)" :unit="$usdt" />
    </div>

    <section class="magic-neon p-4 sm:p-6">
        <x-spin-border />
        <div class="mb-4 grid gap-2 text-sm text-mist-100 md:grid-cols-3">
            <p class="rounded-xl bg-black/25 px-4 py-3"><strong class="text-gold-200">1.</strong> {{ __('Every circle income you earn waits in your Main Wallet.') }}</p>
            <p class="rounded-xl bg-black/25 px-4 py-3"><strong class="text-gold-200">2.</strong> {{ __('Without enough activated directs it stays on hold. As soon as you have N directs, all income of Circle N can be withdrawn, however much it is.') }}</p>
            <p class="rounded-xl bg-black/25 px-4 py-3"><strong class="text-gold-200">3.</strong> {{ __('When you withdraw it, 50% goes to the Club Fund and 50% is yours (of your half: 5% Company, 10% your Activation Fund, 85% to you).') }}</p>
        </div>

        <x-scroll-hint />
        <div class="magic-scroll overflow-x-auto rounded-xl bg-black/25">
            <table class="w-full min-w-[1060px] text-left text-sm">
                <thead class="text-xs font-bold uppercase tracking-wide">
                    <tr>
                        @foreach ([__('Circle'), __('Amount'), __('Your directs'), __('Status'), __('Earned'), __('Withdrawn'), __('Waiting'), __('Withdrawable now'), __('On withdrawal: Club Fund 50%'), __('On withdrawal: yours 50%'), __('To Club Fund so far')] as $heading)
                            <th scope="col" class="px-3 py-2.5 first:pl-4">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10">
                    @foreach ($rows as $row)
                        <tr @class(['opacity-60' => ! $row['entered'] && $row['status'] === Income::NO_INCOME])>
                            <td class="py-2 pl-4 pr-3 font-semibold text-white">{{ __('Circle :n', ['n' => $row['level']]) }}@unless ($row['entered']) <span class="block text-xs font-normal text-mist-300">{{ __('Not entered') }}</span> @endunless</td>
                            <td class="whitespace-nowrap px-3 py-2 text-mist-100">{{ number_format($row['amount']) }} USDT</td>
                            <td class="whitespace-nowrap px-3 py-2 tabular-nums {{ $row['eligible'] ? 'text-emerald-200' : 'text-gold-200' }}">{{ min($row['directs'], $row['level']) }} / {{ $row['level'] }}</td>
                            <td class="px-3 py-2">
                                <span class="whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-bold {{ $tones[$row['status']] }}">{{ __($row['status']) }}</span>
                                @if ($row['status'] === Income::ON_HOLD) <span class="mt-0.5 block whitespace-nowrap text-xs text-gold-200">{{ trans_choice('needs :n more direct|needs :n more directs', $row['level'] - $row['directs'], ['n' => $row['level'] - $row['directs']]) }}</span> @endif
                            </td>
                            <td class="px-3 py-2 tabular-nums text-white">{{ $money($row['earned']) }}</td>
                            <td class="px-3 py-2 tabular-nums text-mist-100">{{ $money($row['withdrawn']) }}</td>
                            <td class="px-3 py-2 tabular-nums text-white">{{ $money($row['pending']) }}</td>
                            <td class="px-3 py-2 tabular-nums font-bold text-[#6dff7c]">{{ $money($row['withdrawable']) }}</td>
                            <td class="px-3 py-2 tabular-nums text-mist-100">{{ $money($row['club_on_withdrawal']) }}</td>
                            <td class="px-3 py-2 tabular-nums text-white">{{ $money($row['yours_on_withdrawal']) }}</td>
                            <td class="px-3 py-2 tabular-nums text-mist-100">{{ $money($row['club_so_far']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-mist-300">{{ __('A direct who becomes inactive no longer counts: the income of that circle is on hold again until you have enough active directs. SIMULATION ONLY, not real USDT, not guaranteed income.') }}</p>
    </section>
</x-app-layout>
