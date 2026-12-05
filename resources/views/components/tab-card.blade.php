@props(['items'])

{{-- Tabs in a card of their own, above the cards with the amounts. See x-tabs for $items. --}}
<div {{ $attributes->merge(['class' => 'magic-panel px-1 pb-1.5 max-sm:[&_a]:px-2.5 max-sm:[&_a]:text-[13px]']) }}>
    <x-spin-border />
    <x-tabs class="border-b-0 max-sm:justify-between max-sm:px-2" :items="$items" />
</div>
