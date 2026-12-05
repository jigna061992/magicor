@props(['member', 'summary', 'tab', 'title', 'subtitle'])

{{-- Page frame for one member's recycles, placements, upgrades and funds, for the member or for an admin. --}}
@php
$isAdmin = auth()->user()->isSuperAdmin();
$url = fn (string $own, string $admin) => $isAdmin ? route($admin, $member) : route($own);
@endphp

<x-app-layout>
    <x-slot name="title">{{ $title }}</x-slot>

    <x-slot name="header">
        @if ($isAdmin) <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-gold-300 hover:underline">&larr; {{ __('All users') }}</a>
            <a href="{{ route('admin.users.dashboard', $member) }}" class="ml-4 text-sm font-medium text-gold-300 hover:underline">{{ __('View dashboard') }}</a> @endif
        <h1 class="text-xl font-semibold text-white">{{ $isAdmin ? $member->name.' · '.$title : $title }}</h1>
        <p class="mt-1 text-sm text-mist-200">{{ $subtitle }}</p>
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <x-tab-card class="mb-5 md:mb-7" :items="[
        [__('Recycles'), $url('recycles.index', 'admin.users.recycles'), $tab === 'recycles'],
        [__('Placements'), $url('placements.index', 'admin.users.placements'), $tab === 'placements'],
        [__('Upgrades'), $url('upgrades.index', 'admin.users.upgrades'), $tab === 'upgrades'],
        [__('Fund Flow'), $url('funds.index', 'admin.users.funds'), $tab === 'flow'],
        [__('Club Fund'), $url('funds.club', 'admin.users.club'), $tab === 'club'],
    ]" />

    <div class="mb-5 grid grid-cols-2 gap-3 md:mb-7 md:gap-6 lg:grid-cols-5">
        <x-stat-card compact class="col-span-2 lg:col-span-1" icon="chart" :label="__('Total income')" :value="number_format($summary['income'], 2)" :hint="__('Circles, Magic Tables and bonuses')" />
        <x-stat-card compact icon="repeat" :label="__('From recycled IDs')" :value="number_format($summary['benefits'], 2)" :hint="__('Part of the total income')" />
        <x-stat-card compact icon="coins" :label="__('To Club Fund')" :value="number_format($summary['club_fund'], 2)" :hint="__('From these boards and tables')" />
        <x-stat-card compact icon="lock" :label="__('Held for upgrade')" :value="number_format($summary['held'], 2)" :hint="__('Pays for the next circle')" />
        <x-stat-card compact icon="clock" :label="__('Pending')" :value="number_format($summary['pending'], 2)" :hint="__('Waiting IDs and open rules')" />
    </div>

    {{ $cards ?? '' }}

    <div class="divide-y divide-white/10 magic-panel">
        <x-spin-border />
        {{ $slot }}
    </div>
</x-app-layout>
