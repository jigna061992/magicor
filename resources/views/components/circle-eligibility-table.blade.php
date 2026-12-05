@props(['rows'])

{{-- The 15 circles of one member: Circle N needs N activated direct referrals (client 2026-12-05). See CircleIncomeReportService::memberCircles(). --}}
@php
$tones = [
    \App\Services\Circle\CircleIncomeReportService::NOT_ELIGIBLE => 'bg-rose-500/15 text-rose-200',
    \App\Services\Circle\CircleIncomeReportService::ELIGIBLE => 'bg-emerald-500/15 text-emerald-200',
    \App\Services\Circle\CircleIncomeReportService::ON_HOLD => 'bg-gold-400/15 text-gold-200',
    \App\Services\Circle\CircleIncomeReportService::RELEASED => 'bg-sky-500/15 text-sky-200',
];
@endphp

<x-scroll-hint />
<div {{ $attributes->merge(['class' => 'magic-scroll overflow-x-auto rounded-xl bg-black/25']) }}>
    <table class="w-full min-w-[980px] text-left text-sm">
        <thead class="text-xs font-bold uppercase tracking-wide">
            <tr>
                @foreach ([__('Circle'), __('Amount'), __('Requirement'), __('Your directs'), __('Status'), __('Held'), __('Released'), __('Your income'), __('To Club Fund'), __('Eligible since')] as $heading)
                    <th scope="col" class="px-3 py-2.5">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-white/10">
            @foreach ($rows as $row)
                <tr @class(['opacity-60' => ! $row['entered']])>
                    <td class="px-3 py-2 font-semibold text-white">{{ __('Circle :n', ['n' => $row['circle']->level]) }}@unless ($row['entered']) <span class="block text-xs font-normal text-mist-300">{{ __('Not entered') }}</span> @endunless</td>
                    <td class="whitespace-nowrap px-3 py-2 text-mist-100">{{ number_format((float) $row['circle']->amount) }} USDT</td>
                    <td class="px-3 py-2 text-mist-100">{{ trans_choice(':n activated direct|:n activated directs', $row['circle']->level, ['n' => $row['circle']->level]) }}</td>
                    <td class="px-3 py-2 tabular-nums text-mist-100">{{ min($row['directs'], $row['circle']->level) }} / {{ $row['circle']->level }}</td>
                    <td class="px-3 py-2"><span class="whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-bold {{ $tones[$row['status']] }}">{{ $row['status'] }}</span></td>
                    @foreach (['held', 'released', 'income', 'club'] as $key)
                        <td class="px-3 py-2 tabular-nums text-white">{{ number_format($row[$key], 2) }}@if ($key === 'income' && $row['activation'] > 0) <span class="block text-xs text-mist-200">{{ __('+ :n to Activation Fund', ['n' => number_format($row['activation'], 2)]) }}</span> @endif</td>
                    @endforeach
                    <td class="whitespace-nowrap px-3 py-2 text-mist-100">{{ $row['qualified_at']?->format('d M Y') ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
