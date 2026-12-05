@props(['state'])

{{-- State of a circle or table: active (gold), done (green), none (quiet). --}}
<span {{ $attributes->merge(['class' => 'inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-[11px] font-bold '.[
    'active' => 'bg-gold-400 text-brand-950',
    'done' => 'bg-emerald-400 text-emerald-950',
    'none' => 'border border-dashed border-white/40 bg-night-950/70 text-mist-100',
][$state]]) }}>{{ $slot }}</span>
