@props(['items'])

{{-- $items: list of [label, url, is this the open page?] --}}
<nav x-data x-init="const open = $el.querySelector('[aria-current]'); if (open) $el.scrollLeft = open.offsetLeft - ($el.clientWidth - open.offsetWidth) / 2" {{ $attributes->merge(['class' => 'flex gap-1 overflow-x-auto border-b border-white/10 px-3 sm:px-4', 'aria-label' => __('Sections')]) }}>
    @foreach ($items as [$label, $url, $active])
        <a href="{{ $url }}" @if ($active) aria-current="page" @endif
           class="whitespace-nowrap border-b-2 px-4 py-3.5 text-sm font-semibold {{ $active ? 'border-gold-400 text-gold-300' : 'border-transparent text-mist-200 hover:text-gold-300' }}">{{ $label }}</a>
    @endforeach
</nav>
