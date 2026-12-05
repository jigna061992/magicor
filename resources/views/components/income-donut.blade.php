@props(['rows', 'amounts' => false])

{{-- The six demo incomes as a ring with a legend. $rows: list of ['name' => , 'amount' => ] in the order of the report. --}}
@php
// Fixed colour for each income, checked for colour-blind readers on the dark card
$colours = ['#c98500', '#9b5cf6', '#e0457b', '#3987e5', '#d95926', '#1a9d6f'];
$total = array_sum(array_column($rows, 'amount'));
$around = 2 * M_PI * 40;
$offset = 0;
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-center gap-x-4 gap-y-4 2xl:gap-x-5']) }}>
    <div class="relative h-36 w-36 shrink-0 {{ $amounts ? '' : 'xl:h-28 xl:w-28 2xl:h-36 2xl:w-36' }}">
        <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90" aria-hidden="true">
            <circle cx="50" cy="50" r="40" fill="none" stroke="#fff" stroke-opacity=".1" stroke-width="15" />
            @foreach ($rows as $i => $row)
                @continue($row['amount'] <= 0)
                @php($length = $row['amount'] / $total * $around)
                <circle cx="50" cy="50" r="40" fill="none" stroke="{{ $colours[$i] }}" stroke-width="15" stroke-dasharray="{{ round(max($length - ($row['amount'] < $total ? 1.5 : 0), .5), 2) }} {{ round($around, 2) }}" stroke-dashoffset="{{ round(-$offset, 2) }}"><title>{{ $row['name'] }}: {{ number_format($row['amount'], 2) }} USDT demo</title></circle>
                @php($offset += $length)
            @endforeach
        </svg>
        <span class="pointer-events-none absolute inset-0 grid place-content-center text-center text-sm leading-tight text-mist-100">
            @if ($amounts) <b class="text-lg tabular-nums text-white">{{ number_format($total, 2) }}</b>{{ __('USDT demo') }} @else <b class="text-2xl text-white">{{ count($rows) }}</b>{{ __('Types') }} @endif
        </span>
    </div>
    <ul class="min-w-[10.5rem] flex-1 space-y-2 text-[13px]">
        @foreach ($rows as $i => $row)
            <li class="flex items-center gap-2 text-mist-100" title="{{ number_format($row['amount'], 2) }} USDT demo"><span class="h-3 w-3 shrink-0 rounded-full" style="background:{{ $colours[$i] }}"></span><span class="flex-1">{{ $row['name'] }}</span><b class="tabular-nums text-white">{{ $amounts ? number_format($row['amount'], 2) : round($total > 0 ? $row['amount'] / $total * 100 : 0).'%' }}</b></li>
        @endforeach
    </ul>
</div>
