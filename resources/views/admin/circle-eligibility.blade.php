{{-- Circle income rules of 2026-12-05 for the admin: who is eligible in which circle, what waits and what was released. View only. --}}
@php
$input = 'rounded-lg border-white/20 text-sm focus:border-brand-500 focus:ring-brand-500';
$tones = [
    \App\Services\Circle\CircleIncomeReportService::NOT_ELIGIBLE => 'bg-rose-500/15 text-rose-200',
    \App\Services\Circle\CircleIncomeReportService::ELIGIBLE => 'bg-emerald-500/15 text-emerald-200',
    \App\Services\Circle\CircleIncomeReportService::ON_HOLD => 'bg-gold-400/15 text-gold-200',
    \App\Services\Circle\CircleIncomeReportService::RELEASED => 'bg-sky-500/15 text-sky-200',
];
@endphp

<x-app-layout>
    <x-slot name="title">{{ __('Circle Eligibility') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Circle Eligibility')" :subtitle="__('Circle N income needs N activated direct referrals. Until then it is held; then half goes to the member and half to the Club Fund.')" />
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <div class="mb-5 grid grid-cols-2 gap-3.5 md:mb-7 md:grid-cols-3 md:gap-5 xl:grid-cols-6">
        @foreach ([
            ['lock', __('Income on hold'), $totals['held']],
            ['check', __('Income released'), $totals['released']],
            ['coins', __('Club Fund from circle income'), $totals['club_from_circles']],
            ['arrow-down', __('Activation Funds received'), $totals['activation_received']],
            ['arrow-up', __('Activation Funds used'), $totals['activation_used']],
            ['rocket', __('Activation Funds available'), $totals['activation_balance']],
        ] as [$icon, $label, $value])
            <x-stat-card compact :icon="$icon" :label="$label" :value="number_format($value, 2)" :unit="__('USDT demo')" />
        @endforeach
    </div>

    <div class="magic-panel">
        <x-spin-border />
        <form method="GET" class="flex flex-wrap items-end gap-3 p-4 sm:px-6">
            <label><span class="mb-1 block text-sm text-mist-200">{{ __('Member') }}</span><input type="search" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('ID, name, email or code') }}" class="{{ $input }} w-44"></label>
            <label><span class="mb-1 block text-sm text-mist-200">{{ __('Circle') }}</span>
                <select name="circle" class="{{ $input }}"><option value="">{{ __('All circles') }}</option>@foreach (range(1, 15) as $level) <option value="{{ $level }}" @selected((int) ($filters['circle'] ?? 0) === $level)>{{ __('Circle :n', ['n' => $level]) }}</option> @endforeach</select></label>
            <label><span class="mb-1 block text-sm text-mist-200">{{ __('Status') }}</span>
                <select name="status" class="{{ $input }}"><option value="">{{ __('All') }}</option>@foreach (['not_eligible' => __('Not eligible'), 'eligible' => __('Eligible'), 'hold' => __('Income on hold'), 'released' => __('Income released')] as $value => $label) <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option> @endforeach</select></label>
            <label><span class="mb-1 block text-sm text-mist-200">{{ __('Board from') }}</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="{{ $input }}"></label>
            <label><span class="mb-1 block text-sm text-mist-200">{{ __('To') }}</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="{{ $input }}"></label>
            <button type="submit" class="rounded-lg bg-gold-400 px-4 py-2 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Filter') }}</button>
            @if (array_filter($filters, fn ($value) => $value !== null)) <a href="{{ url()->current() }}" class="px-2 py-2 text-sm font-medium text-gold-300 hover:underline">{{ __('Clear') }}</a> @endif
            @if ($errors->any()) <p role="alert" class="w-full text-sm text-rose-300">{{ $errors->first() }}</p> @endif
        </form>

        @if ($rows->isEmpty())
            <p class="border-t border-white/10 px-6 py-10 text-center text-sm text-mist-300">{{ __('No boards found.') }}</p>
        @else
            <x-scroll-hint />
            <div class="magic-scroll overflow-x-auto border-t border-white/10">
                <table class="w-full min-w-[1080px] text-left text-sm">
                    <thead class="bg-white/5 text-xs font-bold uppercase tracking-wide">
                        <tr>@foreach ([__('Member'), __('Circle'), __('Directs'), __('Status'), __('Held'), __('Released'), __('Member income'), __('To Club Fund'), __('To Activation Fund'), __('Eligible since')] as $heading) <th scope="col" class="px-3 py-2.5 first:pl-6">{{ $heading }}</th> @endforeach</tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        @foreach ($rows as $row)
                            <tr>
                                <td class="py-2 pl-6 pr-3"><a href="{{ route('admin.users.dashboard', $row->user_id) }}" class="font-semibold text-white hover:text-gold-300">{{ $row->name }}</a> <span class="text-mist-300">#{{ $row->user_id }}</span></td>
                                <td class="whitespace-nowrap px-3 py-2 text-mist-100">{{ __('Circle :n', ['n' => $row->level]) }} · {{ number_format((float) $row->amount) }}</td>
                                <td class="px-3 py-2 tabular-nums text-mist-100">{{ min($row->directs, $row->level) }} / {{ $row->level }}@if ($row->direct) <span class="block text-xs text-mist-300">{{ __('completed by :name', ['name' => $row->direct->name]) }}</span>@endif</td>
                                <td class="px-3 py-2"><span class="whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-bold {{ $tones[$row->status] }}">{{ $row->status }}</span></td>
                                @foreach (['held', 'released', 'income', 'club', 'activation'] as $key) <td class="px-3 py-2 tabular-nums text-white">{{ number_format($row->{$key}, 2) }}</td> @endforeach
                                <td class="whitespace-nowrap px-3 py-2 text-mist-100">{{ $row->qualified_at?->format('d M Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4">{{ $rows->links() }}</div>
        @endif
    </div>
</x-app-layout>
