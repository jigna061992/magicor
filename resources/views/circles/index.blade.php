<x-app-layout>
    <x-slot name="title">{{ __('My Circles') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Magic Circles')" :subtitle="__('15 circles with three positions each. Demo credits only, not real USDT.')" />
    </x-slot>

    <livewire:circles.my-circles />
</x-app-layout>
