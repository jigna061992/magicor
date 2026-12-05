@props([
    'name',
    'show' => false,
    'maxWidth' => '2xl'
])

@php
$maxWidth = [
    'sm' => 'sm:max-w-sm',
    'md' => 'sm:max-w-md',
    'lg' => 'sm:max-w-lg',
    'xl' => 'sm:max-w-xl',
    '2xl' => 'sm:max-w-2xl',
][$maxWidth];
@endphp

{{--
    Native <dialog> modal: Esc-to-close and focus trapping are handled by the browser.
    Open with a button that has data-modal-open="{{ $name }}"; close with data-modal-close.
    data-modal-show="1" opens it on page load (e.g. after a validation error).
--}}
<dialog
    id="modal-{{ $name }}"
    data-modal="{{ $name }}"
    @if ($show) data-modal-show="1" @endif
    {{ $attributes->merge(['class' => 'magic-panel w-full bg-night-800 p-0 text-mist-200 backdrop:bg-black/70 '.$maxWidth]) }}
>
    {{ $slot }}
</dialog>
