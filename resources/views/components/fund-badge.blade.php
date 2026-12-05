@props(['tone'])

{{-- Where a demo amount went. The tone comes from LedgerCategory::tone() or PositionAction::tone(). --}}
@php
$tones = [
    'income' => 'bg-night-950/55 text-emerald-300',
    'club' => 'bg-night-950/55 text-brand-200',
    'hold' => 'bg-night-950/55 text-gold-200',
    'table' => 'bg-night-950/55 text-sky-300',
    'company' => 'bg-night-950/55 text-white',
    'pending' => 'bg-night-950/55 text-rose-300',
    'move' => 'bg-night-950/55 text-fuchsia-300',
];
@endphp

<span {{ $attributes->merge(['class' => 'inline-block whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-semibold '.$tones[$tone]]) }}>{{ $slot }}</span>
