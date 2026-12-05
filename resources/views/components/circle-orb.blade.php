@props(['level', 'name', 'amount', 'ribbon', 'started' => false, 'done' => false, 'seats' => [], 'size' => '15rem', 'compact' => false])

{{--
    A round board: a disc with three seats on its ring. Decorative; the same facts stand as text beside it.
    $seats: position number => 'filled' | 'next' | 'pending' | 'empty'. Colours repeat every six levels.
    $compact: on phones a small orb with only the amount; name and status then stand below it.
--}}
@php
$tone = ['#8d47ea', '#3b82f6', '#10b981', '#f97316', '#14b8a6', '#d946ef'][($level - 1) % 6];
$places = [1 => [50, 13], 2 => [82, 68.5], 3 => [18, 68.5]];
$state = $done ? 'done' : ($started ? 'active' : 'none');
$long = strlen($amount) > 5;
$hide = $compact ? 'max-md:hidden' : '';
@endphp

<div {{ $attributes->merge(['class' => 'orb'.($compact ? ' orb-compact' : '')]) }} data-started="{{ $started ? 1 : 0 }}" data-done="{{ $done ? 1 : 0 }}" style="--tone: {{ $tone }}; --orb-size: {{ $size }}" aria-hidden="true">
    <div class="orb-track"></div>
    <div class="orb-ring"></div>
    <div class="orb-disc">
        <span class="text-sm font-semibold {{ $hide }}">{{ $name }}</span>
        <span class="font-orbitron font-bold leading-tight {{ $long ? 'text-xl' : 'text-3xl' }} {{ $compact ? ($long ? 'max-md:text-[0.7rem]' : (strlen($amount) > 3 ? 'max-md:text-sm' : 'max-md:text-xl')) : '' }}">{{ $amount }}</span>
        <span class="text-[11px] font-semibold {{ $hide }}">{{ __('USDT demo') }}</span>
        <x-state-badge :state="$state" class="mt-1.5 {{ $hide }}">{{ $ribbon }}</x-state-badge>
    </div>
    @foreach ($places as $no => [$x, $y])
        <span class="orb-seat" data-state="{{ $seats[$no] ?? 'empty' }}" style="left: {{ $x }}%; top: {{ $y }}%">{{ $no }}</span>
    @endforeach
</div>
