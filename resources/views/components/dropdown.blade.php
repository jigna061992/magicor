@props(['align' => 'right', 'width' => '48', 'contentClasses' => 'py-1 bg-night-800 border border-gold-400/30'])

@php
$alignmentClasses = match ($align) {
    'left' => 'ltr:origin-top-left rtl:origin-top-right start-0',
    'top' => 'origin-top',
    default => 'ltr:origin-top-right rtl:origin-top-left end-0',
};

$width = match ($width) {
    '48' => 'w-48',
    default => $width,
};
@endphp

{{-- Native <details> dropdown: opens/closes without JS. resources/js/app.js closes it on outside click. --}}
<details class="relative" data-dropdown>
    <summary class="list-none cursor-pointer [&::-webkit-details-marker]:hidden">
        {{ $trigger }}
    </summary>

    <div class="absolute z-50 mt-2 {{ $width }} rounded-md shadow-lg {{ $alignmentClasses }}">
        <div class="rounded-md ring-1 ring-black ring-opacity-5 {{ $contentClasses }}">
            {{ $content }}
        </div>
    </div>
</details>
