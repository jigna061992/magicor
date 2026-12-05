@props(['label', 'value', 'icon' => 'chart', 'hint' => null, 'tone' => 'blue', 'compact' => false, 'unit' => null, 'colorful' => false])

@if ($compact)
{{-- A small card in a row of three or four --}}
<div {{ $attributes->merge(['class' => 'gem min-w-0 p-3 transition md:p-5']) }}>
    <x-spin-border />
    @if ($colorful) <x-color-icon :name="$icon" class="h-11 w-11 md:h-12 md:w-12" /> @else
    <x-glow-icon :name="$icon" :tone="['green' => 'green', 'red' => 'pink'][$tone] ?? 'gold'" class="h-8 w-8 md:h-9 md:w-9" />
    @endif
    <p class="mt-2 text-xs leading-tight text-mist-200 md:text-sm">{{ $label }}</p>
    <p class="mt-1 text-base font-bold tabular-nums leading-tight text-white md:text-2xl">{{ $value }}</p>
    @if ($unit) <p class="text-[11px] font-semibold text-gold-300">{{ $unit }}</p> @endif
    @if ($hint) <p class="mt-1 text-[11px] leading-snug text-mist-200 md:text-xs">{{ $hint }}</p> @endif
</div>
@else
<div {{ $attributes->merge(['class' => 'gem p-5 transition']) }}>
    <x-spin-border />
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm font-medium text-mist-300">{{ $label }}</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-white sm:text-3xl">{{ $value }}</p>
        </div>
        <x-glow-icon :name="$icon" :tone="['green' => 'green', 'red' => 'pink'][$tone] ?? 'gold'" class="hidden h-10 w-10 sm:block" />
    </div>
    @if ($hint)
        <p class="mt-3 text-xs text-mist-300">{{ $hint }}</p>
    @endif
</div>
@endif
