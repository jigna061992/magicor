@props(['icon', 'label', 'open' => false])

{{-- Menu entries that belong together. Open while one of its pages is shown. --}}
<details @if ($open) open @endif class="group">
    <summary class="magic-link cursor-pointer list-none">
        <x-glow-icon :name="$icon" class="h-6 w-6" />
        <span class="flex-1">{{ $label }}</span>
        <x-icon name="chevron-down" class="h-4 w-4 transition-transform group-open:rotate-180" />
    </summary>
    <div class="ml-5 mt-1 space-y-1 border-l border-white/15 pl-2">{{ $slot }}</div>
</details>
