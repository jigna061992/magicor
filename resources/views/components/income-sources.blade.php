@props(['sources'])

{{--
    How the member's income was made (client 2026-12-07): every circle and recycle of the own boards, every own Magic Table,
    and the Club Fund incomes. Figures come from the demo ledger (IncomeSourceService). SIMULATION ONLY.
--}}
@php
$money = fn (float $amount) => $amount > 0 ? number_format($amount, 2) : '—';
$recycle = fn (int $no) => $no === 0 ? __('First board') : __('Recycle :n', ['n' => $no]);
$totals = $sources['totals'];
$th = 'px-3 py-2 text-right font-semibold first:pl-4 first:text-left';
$td = 'px-3 py-2 text-right tabular-nums first:pl-4 first:text-left';
@endphp

<x-dash-card icon="coins" :title="__('How your income is made')" {{ $attributes }}>
    <div class="space-y-5">
        <div>
            <h3 class="text-sm font-bold text-gold-200">{{ __('Circles and recycles') }}</h3>
            <p class="mt-0.5 text-xs text-mist-200">{{ __('Each board has three positions. Your income: half to you and half to the Club Fund (client rule). Some positions go to the Club Fund by the PDF rule (for example Recycle 2 and 4, first position).') }}</p>
            @if ($sources['boards'] === [])
                <p class="mt-2 rounded-xl bg-black/25 px-4 py-3 text-sm text-mist-200">{{ __('No circle income yet.') }}</p>
            @else
                <div class="magic-scroll mt-2 max-h-80 overflow-auto rounded-xl bg-black/25">
                    <table class="w-full min-w-[560px] text-sm">
                        <thead class="sticky top-0 bg-[#2a0a40] text-xs text-mist-200">
                            <tr>
                                <th scope="col" class="{{ $th }}">{{ __('Circle') }}</th>
                                <th scope="col" class="{{ $th }} !text-left">{{ __('Board') }}</th>
                                <th scope="col" class="{{ $th }}">{{ __('To you') }}</th>
                                <th scope="col" class="{{ $th }}">{{ __('Club Fund (PDF position)') }}</th>
                                <th scope="col" class="{{ $th }}">{{ __('Club Fund 50%') }}</th>
                                <th scope="col" class="{{ $th }}">{{ __('Activation Fund') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10 text-white">
                            @foreach ($sources['boards'] as $row)
                                <tr>
                                    <td class="{{ $td }}">{{ __('Circle :n', ['n' => $row['level']]) }} <span class="text-xs text-mist-300">({{ number_format($row['amount']) }})</span></td>
                                    <td class="{{ $td }} !text-left">{{ $recycle($row['recycle']) }}</td>
                                    <td class="{{ $td }} font-bold text-[#6dff7c]">{{ $money($row['income']) }}</td>
                                    <td class="{{ $td }}">{{ $money($row['club_rule']) }}</td>
                                    <td class="{{ $td }}">{{ $money($row['club_half']) }}</td>
                                    <td class="{{ $td }}">{{ $money($row['activation']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="sticky bottom-0 border-t border-white/20 bg-[#2a0a40] font-bold text-white">
                            <tr>
                                <td class="{{ $td }}" colspan="2">{{ __('Total') }}</td>
                                <td class="{{ $td }} text-[#6dff7c]">{{ number_format($totals['board_income'], 2) }}</td>
                                <td class="{{ $td }}">{{ number_format($totals['club_rule'], 2) }}</td>
                                <td class="{{ $td }}">{{ number_format($totals['club_half'], 2) }}</td>
                                <td class="{{ $td }}">{{ number_format($totals['activation'], 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>

        <div>
            <h3 class="text-sm font-bold text-gold-200">{{ __('Your Magic Tables') }}</h3>
            <p class="mt-0.5 text-xs text-mist-200">{{ __('Seat 1 goes to the Club Fund, seat 2 to the Activation Fund, seat 3 is your income.') }}</p>
            @if ($sources['tables'] === [])
                <p class="mt-2 rounded-xl bg-black/25 px-4 py-3 text-sm text-mist-200">{{ __('No Magic Table income yet.') }}</p>
            @else
                <div class="magic-scroll mt-2 overflow-x-auto rounded-xl bg-black/25">
                    <table class="w-full min-w-[480px] text-sm">
                        <thead class="text-xs text-mist-200">
                            <tr>
                                <th scope="col" class="{{ $th }}">{{ __('Magic Table') }}</th>
                                <th scope="col" class="{{ $th }}">{{ __('Seat 1: Club Fund') }}</th>
                                <th scope="col" class="{{ $th }}">{{ __('Seat 2: Activation Fund') }}</th>
                                <th scope="col" class="{{ $th }}">{{ __('Seat 3: to you') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10 text-white">
                            @foreach ($sources['tables'] as $row)
                                <tr>
                                    <td class="{{ $td }}">{{ __('Table :n', ['n' => $row['level']]) }} <span class="text-xs text-mist-300">({{ number_format($row['amount']) }})</span></td>
                                    <td class="{{ $td }}">{{ $money($row['club']) }}</td>
                                    <td class="{{ $td }}">{{ $money($row['activation']) }}</td>
                                    <td class="{{ $td }} font-bold text-[#6dff7c]">{{ $money($row['income']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div>
            <h3 class="text-sm font-bold text-gold-200">{{ __('From the Club Fund') }}</h3>
            <dl class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                @foreach ([__('Direct Referral Incentive') => 'referral', __('Value Back Bonus') => 'value_back', __('Royalty') => 'royalty', __('Salary') => 'salary'] as $label => $key)
                    <div class="rounded-xl bg-black/25 px-3 py-2">
                        <dt class="text-xs text-mist-200">{{ $label }}</dt>
                        <dd class="font-bold tabular-nums text-white">{{ number_format($sources['incentives'][$key], 2) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <p class="text-xs font-bold text-gold-200">{{ __('DEMO CREDITS – NOT REAL USDT. SIMULATION ONLY, not guaranteed income.') }}</p>
    </div>
</x-dash-card>
