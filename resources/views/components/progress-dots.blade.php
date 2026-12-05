@props(['states'])

{{-- One dot for each of the 15 levels. $states: list of 'done' | 'open' | 'none'. The numbers stand beside it as text. --}}
<div {{ $attributes->merge(['class' => 'flex flex-wrap gap-1 sm:gap-1.5']) }} aria-hidden="true">
    @foreach ($states as $state)
        <span class="h-3.5 w-3.5 rounded-full {{ ['done' => 'bg-gold-400 shadow-[0_0_8px_rgb(253_191_45/.7)]', 'open' => 'bg-brand-500 ring-2 ring-gold-300', 'none' => 'border border-white/25'][$state] }}"></span>
    @endforeach
</div>
