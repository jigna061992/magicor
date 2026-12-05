<x-admin-funds :summary="$summary" tab="club" :title="__('Club Fund')" :subtitle="__('What the Club Fund collected, how it divides, and what was paid.')">
    <section>
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div class="max-w-xl">
                <h2 class="font-semibold text-white">{{ __('How the Club Fund divides') }}</h2>
                <p class="mt-1 text-sm text-mist-200">{{ __('Collected :collected = paid :paid + still in the fund :balance (demo USDT).', ['collected' => number_format((float) $club['collected'], 2), 'paid' => number_format((float) $club['paid'], 2), 'balance' => number_format((float) $club['balance'], 2)]) }}</p>
            </div>
            <form method="POST" action="{{ route('admin.funds.club.distribute') }}" data-submit-once>
                @csrf
                <button type="submit" onclick="return confirm(@js(__('Distribute every share that is due now? Payouts cannot be undone. Demo credits only.')))" class="min-h-[2.75rem] rounded-lg bg-gold-400 px-4 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Distribute everything due') }}</button>
            </form>
        </div>
        <x-scroll-hint />
        <div class="magic-scroll overflow-x-auto border-t border-white/10">
            <table class="w-full min-w-[780px] text-left text-sm">
                <thead class="bg-white/5 text-mist-200">
                    <tr>
                        <th scope="col" class="px-3 py-2.5 pl-6 font-medium">{{ __('Share') }}</th>
                        @foreach (['%', __('Paid'), __('Kept for it')] as $heading) <th scope="col" class="px-3 py-2.5 text-right font-medium">{{ $heading }}</th> @endforeach
                        <th scope="col" class="px-3 py-2.5 font-medium">{{ __('Last run') }}</th>
                        <th scope="col" class="px-3 py-2.5 pr-6 font-medium">{{ __('Runs by itself (India time)') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10 tabular-nums">
                    @foreach ($club['rows'] as $row)
                        <tr class="text-mist-100">
                            <td class="px-3 py-3 pl-6"><a href="{{ route($row['route']) }}" class="font-semibold text-gold-300 hover:underline">{{ $row['name'] }}</a></td>
                            <td class="px-3 py-3 text-right">{{ $row['percent'] }}</td>
                            <td class="px-3 py-3 text-right font-semibold text-emerald-300">{{ number_format((float) $row['paid'], 2) }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format((float) $row['kept'], 2) }}</td>
                            <td class="whitespace-nowrap px-3 py-3">
                                @if ($row['last'])
                                    {{ $row['last']->dateLabel() }}
                                    @if ($row['last']->status === \App\Enums\IncentiveRunStatus::Failed) <x-fund-badge tone="pending">{{ $row['last']->status->label() }}</x-fund-badge> @endif
                                @else
                                    {{ __('Never') }}
                                @endif
                            </td>
                            <td class="px-3 py-3 pr-6">{{ $row['when'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-white/20 font-semibold text-white tabular-nums">
                    <tr>
                        <td class="px-3 py-3 pl-6">{{ __('Total') }}</td>
                        <td class="px-3 py-3 text-right">{{ array_sum(array_column($club['rows'], 'percent')) }}</td>
                        <td class="px-3 py-3 text-right">{{ number_format((float) $club['paid'], 2) }}</td>
                        <td class="px-3 py-3 text-right">{{ number_format((float) $club['balance'], 2) }}</td>
                        <td colspan="2" class="px-3 py-3 pr-6 font-normal text-mist-200">@if ((float) $club['free'] !== 0.0) {{ __('of it :amount belongs to no share', ['amount' => number_format((float) $club['free'], 2)]) }} @endif</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
    <section>
        <h2 class="px-5 pt-5 font-semibold text-white sm:px-6">{{ __('Club Fund entries') }} <span class="text-mist-300">({{ number_format($entries->total()) }})</span></h2>
        @include('wallet.partials.ledger', ['isOut' => fn () => null, 'searchable' => true, 'fixedCategory' => true])
    </section>
</x-admin-funds>
