{{-- Request a demo fund from the admin (client 2026-12-14): it arrives in the member's own Activation Fund and can activate any ID. --}}
@php $usdt = __('USDT demo'); @endphp

<x-app-layout>
    <x-slot name="title">{{ __('Request Fund') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Request Fund')" :subtitle="__('Ask the admin for demo credits. They arrive in your Activation Fund, and you can activate your own or any other ID with them. SIMULATION ONLY.')" />
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <div class="mb-5 grid grid-cols-2 gap-3.5 md:mb-7 md:grid-cols-3 md:gap-5">
        <x-stat-card compact class="col-span-2 md:col-span-1" icon="rocket" :label="__('Activation Fund balance')" :value="number_format($fund['balance'], 2)" :unit="$usdt" />
        <x-stat-card compact icon="arrow-down" :label="__('Total received')" :value="number_format($fund['received'], 2)" :unit="$usdt" />
        <x-stat-card compact icon="arrow-up" :label="__('Total used')" :value="number_format($fund['used'], 2)" :unit="$usdt" />
    </div>

    <section class="magic-neon mb-5 p-4 sm:p-6 md:mb-7">
        <x-spin-border />
        <div class="chart-head"><h2><x-glow-icon name="coins" tone="green" class="h-7 w-7" /> {{ __('Ask the admin for a fund') }}</h2></div>

        @if ($pending)
            <p class="text-sm text-mist-200">{{ __('You already have a fund request waiting for the admin. You can send a new one after it is approved or rejected.') }}</p>
        @else
            <form method="POST" action="{{ route('fund-requests.store') }}" data-submit-once class="grid gap-4 md:grid-cols-[14rem_1fr_auto] md:items-end">
                @csrf
                <label class="block">
                    <span class="mb-1 block text-sm text-mist-200">{{ __('Amount (:unit)', ['unit' => $usdt]) }}</span>
                    <input type="text" inputmode="decimal" name="amount" value="{{ old('amount') }}" required maxlength="12" placeholder="{{ __('e.g. 100') }}" class="w-full" @error('amount') aria-invalid="true" @enderror>
                    <x-input-error class="mt-1" :messages="$errors->get('amount')" />
                </label>
                <label class="block">
                    <span class="mb-1 block text-sm text-mist-200">{{ __('Note for the admin') }} <span class="text-mist-300">({{ __('optional') }})</span></span>
                    <input type="text" name="note" value="{{ old('note') }}" maxlength="255" placeholder="{{ __('e.g. to activate my team\'s IDs') }}" class="w-full">
                    <x-input-error class="mt-1" :messages="$errors->get('note')" />
                </label>
                <button type="submit" class="gold-pill" data-busy-label="{{ __('Please wait…') }}">{{ __('Send request') }}</button>
            </form>
            <p class="mt-3 text-xs text-mist-200">{{ __('The admin decides the final amount. Approved credits go to your Activation Fund, never to your Main Wallet, so they cannot be withdrawn.') }}</p>
        @endif
    </section>

    <section class="magic-panel">
        <x-spin-border />
        <h2 class="px-5 pt-5 font-semibold text-white sm:px-6">{{ __('Your fund requests') }}</h2>
        @if ($requests->isEmpty())
            <p class="px-6 py-8 text-sm text-mist-300">{{ __('No fund requests yet.') }}</p>
        @else
            <x-scroll-hint />
            <div class="magic-scroll mt-3 overflow-x-auto border-t border-white/10">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-white/5 text-xs font-bold uppercase tracking-wide">
                        <tr>@foreach ([__('Reference'), __('Date'), __('From'), __('Asked'), __('Given'), __('Status'), __('Note')] as $heading) <th scope="col" class="px-3 py-2.5 first:pl-6">{{ $heading }}</th> @endforeach</tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        @foreach ($requests as $row)
                            @php
                                $state = $row->status->value;
                                $tone = $state === 'pending' ? 'text-gold-300' : ($state === 'approved' ? 'text-emerald-300' : 'text-rose-300');
                            @endphp
                            <tr class="align-top">
                                <td class="py-2.5 pl-6 pr-3 font-mono text-white">{{ $row->reference() }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-mist-100">{{ $row->created_at->format('d M Y, H:i') }}</td>
                                <td class="px-3 py-2.5 text-mist-100">{{ $row->isFromAdmin() ? __('Given by admin') : __('Your request') }}</td>
                                <td class="px-3 py-2.5 tabular-nums text-white">{{ $row->requested_amount !== null ? number_format((float) $row->requested_amount, 2) : '—' }}</td>
                                <td class="px-3 py-2.5 tabular-nums text-white">{{ $state === 'approved' ? number_format((float) $row->amount, 2) : '—' }}</td>
                                <td class="px-3 py-2.5 font-semibold {{ $tone }}">{{ __($row->status->label()) }}</td>
                                <td class="max-w-[14rem] px-3 py-2.5 text-xs text-mist-200">
                                    {{ $row->note }}
                                    @if ($state === 'rejected' && $row->rejection_reason) <span class="block text-rose-300">{{ $row->rejection_reason }}</span> @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4">{{ $requests->links() }}</div>
        @endif
    </section>
</x-app-layout>
