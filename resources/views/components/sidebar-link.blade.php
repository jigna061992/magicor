@props(['href' => null, 'icon', 'active' => false, 'soon' => false])

@if ($soon)
    {{-- Module not built yet: shown for orientation, not clickable. --}}
    <span class="flex cursor-not-allowed items-center gap-3.5 px-4 py-2.5 text-[15px] font-medium text-mist-300/80" title="{{ __('Coming in a later module') }}">
        <x-glow-icon :name="$icon" class="h-6 w-6" />
        <span class="flex-1">{{ $slot }}</span>
        <span class="rounded-full bg-white/10 px-2 py-0.5 text-xs font-semibold">{{ __('Soon') }}</span>
    </span>
@else
    <a href="{{ $href }}" @if ($active) aria-current="page" @endif class="magic-link">
        <x-glow-icon :name="$icon" class="h-6 w-6" />
        <span class="flex-1">{{ $slot }}</span>
    </a>
@endif
