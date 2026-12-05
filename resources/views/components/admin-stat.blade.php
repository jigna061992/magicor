@props(['icon', 'tone', 'label', 'card', 'unit' => null])

{{-- Number card of the admin dashboard, see DashboardChartService::cards(). The line shows the last 14 days. --}}
@php
$decimals = $unit ? 2 : 0;
$line = \App\Support\ChartPath::line($card['trend'], 100, 34, max(max($card['trend']), 1), min(min($card['trend']), 0));
$id = 'sp'.\Illuminate\Support\Str::random(6);
$colour = ['violet' => '#b96bff', 'gold' => '#ffc13b', 'pink' => '#ff4d79'][$tone];
$down = $card['week'] < 0;
@endphp
<a {{ $attributes->merge(['class' => "stat-tile stat-tile-{$tone}"]) }}>
    <x-glow-icon :name="$icon" :tone="$tone" class="h-9 w-9 md:h-10 md:w-10" />
    <span class="mt-1 block text-right text-xl font-bold leading-tight text-white 2xl:text-2xl">{{ number_format($card['value'], $decimals) }} @if ($unit) <small class="text-xs font-semibold">{{ $unit }}</small> @endif</span>
    <span class="block text-right text-[13px] leading-tight text-mist-100">{{ $label }}</span>
    <span class="relative z-[1] mt-auto pt-3 text-xs font-bold {{ $down ? 'text-rose-300' : 'text-[#6dff7c]' }}"><span aria-hidden="true">{{ $down ? '↓' : '↑' }}</span> {{ ($down ? '−' : '+').number_format(abs($card['week']), $decimals) }} <span class="block font-medium text-mist-200">{{ __('in 7 days') }}</span></span>
    <svg class="stat-tile-line" viewBox="0 -3 100 40" preserveAspectRatio="none" aria-hidden="true">
        <defs><linearGradient id="{{ $id }}" x1="0" y1="0" x2="0" y2="1"><stop stop-color="{{ $colour }}" stop-opacity=".4" /><stop offset="1" stop-color="{{ $colour }}" stop-opacity="0" /></linearGradient></defs>
        <path d="{{ $line }} L100 37 L0 37 Z" fill="url(#{{ $id }})" />
        <path d="{{ $line }}" fill="none" stroke="{{ $colour }}" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linecap="round" />
    </svg>
</a>
