@php([$state, $label] = ['waiting' => ['none', __('Waiting')], 'running' => ['active', __('Running')], 'cap_reached' => ['done', __('Maximum reached')]][$overview['status']])

<x-app-layout>
    <x-slot name="title">{{ __('Value Back Bonus') }}</x-slot>

    <x-slot name="header">
        <h1 class="text-xl font-semibold text-white">{{ __('Value Back Bonus') }}</h1>
        <p class="mt-1 text-sm text-mist-200">{{ __('For every member. You do not need to refer anyone.') }}</p>
    </x-slot>

    <x-demo-credits-notice class="mb-5" />

    <div class="space-y-5 md:space-y-7">
        <section class="magic-neon p-5 sm:p-6">
            <x-spin-border />
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-bold text-white">{{ __('Received') }}</h2>
                <x-state-badge :state="$state">{{ $label }}</x-state-badge>
            </div>
            <p class="mt-2 tabular-nums text-white"><span class="text-4xl font-bold">{{ number_format((float) $overview['received'], 2) }}</span> <span class="text-sm">/ {{ (float) $overview['cap'] }} {{ __('USDT demo') }}</span></p>
            <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-night-950/60" role="progressbar" aria-label="{{ __('Received of the maximum') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $overview['percent'] }}">
                <div class="h-full rounded-full {{ $overview['percent'] === 100 ? 'bg-emerald-400' : 'bg-gold-400' }}" style="width: {{ $overview['percent'] }}%"></div>
            </div>
            <dl class="mt-5 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-3">
                @foreach ([
                    [__('Your bonus starts'), $overview['starts_at']?->format('d M Y') ?? '—', __(':days days after your activation', ['days' => config('magicor.value_back.wait_days')])],
                    [__('Shared'), __(':percent% of new Club Fund money', ['percent' => config('magicor.club_fund_shares')['Value Back Bonus']]), __('every night, equally among all members')],
                    [__('Withdrawal'), __('Not available in this demo'), __('The plan names a minimum of 5 USDT, in two parts.')],
                ] as [$term, $value, $hint])
                    <div><dt class="text-mist-200">{{ $term }}</dt><dd class="mt-0.5 font-semibold text-white">{{ $value }}</dd><dd class="text-xs text-mist-200">{{ $hint }}</dd></div>
                @endforeach
            </dl>
        </section>

        <p class="rounded-xl border border-gold-400/40 bg-night-950/60 px-4 py-3 text-sm text-gold-200">{{ __('Amounts are up to amounts and depend on the Club Fund and the number of members. Not guaranteed.') }} {{ __('Demo credits only, not real USDT.') }}</p>

        <section class="magic-panel">
            <x-spin-border />
            <h2 class="p-5 font-semibold text-white sm:px-6">{{ __('Payout history') }} <span class="text-mist-300">({{ $payouts->total() }})</span></h2>
            @if ($payouts->isEmpty())
                <p class="border-t border-white/10 px-6 py-8 text-center text-sm text-mist-200">{{ __('No payouts yet.') }}</p>
            @else
                <table class="w-full text-left text-sm">
                    <thead class="bg-white/5 text-mist-200"><tr>
                        <th scope="col" class="px-3 py-2.5 pl-5 font-medium sm:pl-6">{{ __('Day') }}</th>
                        <th scope="col" class="px-3 py-2.5 pr-5 text-right font-medium sm:pr-6">{{ __('Demo credits') }}</th>
                    </tr></thead>
                    <tbody class="divide-y divide-white/10">
                        @foreach ($payouts as $payout)
                            <tr>
                                <td class="px-3 py-3 pl-5 text-mist-100 sm:pl-6">{{ $payout->run->dateLabel() }}</td>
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
