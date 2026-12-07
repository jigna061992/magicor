@php
$states = ['locked' => ['none', __('Locked')], 'qualified' => ['active', __('Qualified')], 'cap_reached' => ['done', __('Maximum reached')]];
$usdt = fn (string $amount) => number_format((float) $amount, fmod((float) $amount, 1) ? 2 : 0);
@endphp

<x-app-layout>
    <x-slot name="title">{{ __('Direct Referral Incentive') }}</x-slot>

    <x-slot name="header">
        <h1 class="text-xl font-semibold text-white">{{ __('Direct Referral Incentive') }}</h1>
        <p class="mt-1 text-sm text-mist-200">{{ __('Part of the Club Fund is shared equally every day among the members who reached each level.') }}</p>
    </x-slot>

    <x-demo-credits-notice class="mb-5" />

    <div class="space-y-5 md:space-y-7">
        <div class="grid grid-cols-2 gap-3 md:gap-6">
            <x-stat-card compact icon="users" :label="__('Active directs')" :value="number_format($overview['directs'])" />
            <x-stat-card compact icon="chart" :label="__('Received of :cap', ['cap' => $usdt($overview['cap'])])" :value="number_format((float) $overview['earned'], 2)" :unit="__('USDT demo')" />
        </div>

        <div class="grid gap-5 md:grid-cols-3 md:gap-6">
            @foreach ($overview['tiers'] as $no => $tier)
                @php([$state, $label] = $states[$tier['status']])
                <section class="magic-neon p-5">
                    <x-spin-border />
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-bold text-white">{{ __(':rank Rank', ['rank' => $tier['name']]) }}</h2>
                        <x-state-badge :state="$state">{{ $label }}</x-state-badge>
                    </div>

                    <p class="mt-4 flex justify-between gap-2 text-sm text-mist-100"><span>{{ __('Active directs') }}</span><span class="font-semibold tabular-nums text-white">{{ min($overview['directs'], $tier['required']) }} / {{ $tier['required'] }}</span></p>
                    <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-night-950/60" role="progressbar" aria-label="{{ __('Progress of :rank Rank', ['rank' => $tier['name']]) }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $tier['progress'] }}">
                        <div class="h-full rounded-full {{ $tier['progress'] === 100 ? 'bg-emerald-400' : 'bg-gold-400' }}" style="width: {{ $tier['progress'] }}%"></div>
                    </div>

                    <p class="mt-5 text-sm text-mist-200">{{ __('Received') }}</p>
                    <p class="tabular-nums text-white"><span class="text-2xl font-bold">{{ number_format((float) $tier['earned'], 2) }}</span> <span class="text-sm">/ {{ $usdt($tier['cap']) }} {{ __('USDT demo') }}</span></p>
                    <p class="mt-2 text-xs text-mist-200">{{ __(':percent% of new Club Fund money, shared equally among all :rank achievers.', ['percent' => (float) $tier['percent'], 'rank' => $tier['name']]) }}</p>
                </section>
            @endforeach
        </div>

        <p class="rounded-xl border border-gold-400/40 bg-night-950/60 px-4 py-3 text-sm text-gold-200">{{ __('Amounts are up to amounts and depend on the Club Fund and number of achievers. Not guaranteed.') }} {{ __('Demo credits only, not real USDT.') }}</p>

        <section class="magic-panel">
            <x-spin-border />
            <h2 class="p-5 font-semibold text-white sm:px-6">{{ __('Payout history') }} <span class="text-mist-300">({{ $payouts->total() }})</span></h2>
            @if ($payouts->isEmpty())
                <p class="border-t border-white/10 px-6 py-8 text-center text-sm text-mist-200">{{ __('No payouts yet.') }}</p>
            @else
                <table class="w-full text-left text-sm">
                    <thead class="bg-white/5 text-mist-200"><tr>
                        <th scope="col" class="px-3 py-2.5 pl-5 font-medium sm:pl-6">{{ __('Day') }}</th>
                        <th scope="col" class="px-3 py-2.5 font-medium">{{ __('Rank') }}</th>
                        <th scope="col" class="px-3 py-2.5 pr-5 text-right font-medium sm:pr-6">{{ __('Demo credits') }}</th>
                    </tr></thead>
                    <tbody class="divide-y divide-white/10">
                        @foreach ($payouts as $payout)
                            <tr>
                                <td class="whitespace-nowrap px-3 py-3 pl-5 text-mist-100 sm:pl-6">{{ $payout->run->dateLabel() }}</td>
                                <td class="px-3 py-3 text-mist-100">{{ \App\Models\DirectReferralIncentiveSetting::rank($payout->tier) }}</td>
                                <td class="px-3 py-3 pr-5 text-right font-semibold tabular-nums text-emerald-300 sm:pr-6">+{{ number_format((float) $payout->paid_amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($payouts->hasPages()) <div class="border-t border-white/10 px-6 py-3">{{ $payouts->links() }}</div> @endif
            @endif
        </section>
    </div>
</x-app-layout>
