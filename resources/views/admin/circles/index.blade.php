<x-app-layout>
    <x-slot name="title">{{ __('Circle Management') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Magic Circles')" :subtitle="__('The boards of every member. View only: positions fill automatically.')" />
    </x-slot>

    <livewire:admin.circle-simulator />
</x-app-layout>
