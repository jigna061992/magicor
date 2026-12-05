@php($states = ['locked' => ['none', __('Locked')], 'qualified' => ['active', __('Qualified')], 'cap_reached' => ['done', __('Maximum reached')]])

<x-app-layout>
    <x-slot name="title">{{ __('Salary') }}</x-slot>

    <x-slot name="header">
        <h1 class="text-xl font-semibold text-white">{{ __('Monthly Salary') }}</h1>
        <p class="mt-1 text-sm text-mist-200">{{ __('Part of the Club Fund is shared equally every month among the members with a large enough team.') }}</p>
    </x-slot>

    <x-demo-credits-notice class="mb-5" />

    <div class="space-y-5 md:space-y-7">
        <div class="grid grid-cols-2 gap-3 md:gap-6">
            <x-stat-card compact icon="users" :label="__('Active directs')" :value="$overview['directs']" />
            <x-stat-card compact icon="chart" :label="__('Received of :cap', ['cap' => number_format($overview['cap'])])" :value="number_format((float) $overview['received'], 2)" :unit="__('USDT demo')" />
        </div>

        <div class="grid gap-5 md:grid-cols-2 md:gap-6">
            @foreach ($overview['goals'] as $no => $goal)
                @php([$state, $label] = $states[$goal['status']])
                <section class="magic-neon p-5">
                    <x-spin-border />
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-bold text-white">{{ __('Salary :n', ['n' => $no]) }}</h2>
                        <x-state-badge :state="$state">{{ $label }}</x-state-badge>
                    </div>

                    @foreach ([
                        [__('Your active directs'), $overview['directs'], $goal['directs']],
                        [__('Directs who have :n active directs themselves', ['n' => $goal['leg_directs']]), $goal['strong'], $goal['legs']],
                    ] as [$term, $have, $need])
                        @php($percent = min(100, intdiv($have * 100, $need)))
                        <p class="mt-4 flex items-end justify-between gap-3 text-sm text-mist-100"><span>{{ $term }}</span><span class="whitespace-nowrap font-semibold tabular-nums text-white">{{ min($have, $need) }} / {{ $need }}</span></p>
                        <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-night-950/60" role="progressbar" aria-label="{{ $term }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                            <div class="h-full rounded-full {{ $percent === 100 ? 'bg-emerald-400' : 'bg-gold-400' }}" style="width: {{ $percent }}%"></div>
                        </div>
                    @endforeach

                    <p class="mt-5 text-sm text-mist-200">{{ __('Received') }}</p>
                    <p class="tabular-nums text-white"><span class="text-2xl font-bold">{{ number_format((float) $goal['received'], 2) }}</span> <span class="text-sm">/ {{ number_format($goal['cap']) }} {{ __('USDT demo') }}</span></p>
                    <p class="mt-2 text-xs text-mist-200">{{ __(':percent% of new Club Fund money, shared equally on the 1st of the next month.', ['percent' => $goal['percent']]) }}</p>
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
                        <th scope="col" class="px-3 py-2.5 pl-5 font-medium sm:pl-6">{{ __('Month') }}</th>
                        <th scope="col" class="px-3 py-2.5 font-medium">{{ __('Salary') }}</th>
                        <th scope="col" class="px-3 py-2.5 pr-5 text-right font-medium sm:pr-6">{{ __('Demo credits') }}</th>
                    </tr></thead>
                    <tbody class="divide-y divide-white/10">
                        @foreach ($payouts as $payout)
                            <tr>
                                <td class="px-3 py-3 pl-5 text-mist-100 sm:pl-6">{{ $payout->run->dateLabel() }}</td>
                                <td class="px-3 py-3 text-mist-100">{{ $payout->salary_no }}</td>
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
