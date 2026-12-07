{{--
    Magic Table Activity (client 2026-12-07): who sat on which position of the member's own tables, and where each seat
    amount went: seat 1 Club Fund, seat 2 Activation Fund, seat 3 the member's income. Read from the demo ledger. SIMULATION ONLY.
--}}
@php
$usdt = __('USDT demo');
$goesTo = [
    1 => [__('Club Fund'), 'bg-violet-500/20 text-violet-200'],
    2 => [__('Activation Fund'), 'bg-sky-500/20 text-sky-200'],
    3 => [__('Your income'), 'bg-emerald-500/20 text-emerald-200'],
];
$th = 'px-3 py-2.5 first:pl-6 last:pr-6';
$td = 'px-3 py-3 first:pl-6 last:pr-6';
@endphp

<x-app-layout>
    <x-slot name="title">{{ __('Magic Table Activity') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Magic Table Activity')" :subtitle="__('Who sat on your Magic Tables, on which position, and where each amount went. Demo credits only, not real USDT.')" />
    </x-slot>

    <div class="space-y-5 md:space-y-7">
        <div class="grid gap-3 sm:grid-cols-3">
            @foreach ($goesTo as $no => [$label, $tone])
                <p class="rounded-xl border border-white/15 bg-black/25 px-4 py-3 text-sm text-mist-100">
                    <span class="mr-1 inline-grid h-6 w-6 place-items-center rounded-full bg-gold-400 font-bold text-brand-950">{{ $no }}</span>
                    {{ __('Position :n', ['n' => $no]) }} → <span class="rounded-md px-2 py-0.5 font-semibold {{ $tone }}">{{ $label }}</span>
                </p>
            @endforeach
        </div>

        <section class="magic-panel">
            <x-spin-border />
            <div class="flex flex-wrap items-center justify-between gap-3 p-5 sm:px-6">
                <h2 class="font-semibold text-white">{{ __('Members on your tables') }} <span class="text-mist-300">({{ $seats->total() }})</span></h2>
                <form method="GET" action="{{ route('magic-tables.activity') }}" class="flex gap-2">
                    <label for="level" class="sr-only">{{ __('Magic Table') }}</label>
                    <select id="level" name="level" onchange="this.form.submit()" class="chart-select">
                        <option value="">{{ __('All tables') }}</option>
                        @foreach (range(1, 15) as $level)
                            <option value="{{ $level }}" @selected((int) ($filters['level'] ?? 0) === $level)>{{ __('Table :n', ['n' => $level]) }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="chart-select">{{ __('Show') }}</button></noscript>
                </form>
            </div>

            @if ($seats->isEmpty())
                <p class="border-t border-white/10 px-6 py-8 text-center text-sm text-mist-200">{{ __('Nobody has sat on your Magic Tables yet.') }}</p>
            @else
                <x-scroll-hint />
                <div class="magic-scroll overflow-x-auto border-t border-white/10">
                    <table class="w-full min-w-[820px] text-left text-sm">
                        <thead class="bg-white/5 text-xs font-bold uppercase tracking-wide text-mist-200">
                            <tr>@foreach ([__('Date'), __('Table'), __('Position'), __('Member'), __('Amount'), __('Goes to'), __('Credited')] as $heading) <th scope="col" class="{{ $th }}">{{ $heading }}</th> @endforeach</tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            @foreach ($seats as $seat)
                                @php
                                [$label, $tone] = $goesTo[$seat->position_no] ?? [__('Pending'), 'bg-white/10 text-mist-200'];
                                $credited = (float) $seat->ledgerEntries->sum('amount');
                                $member = $seat->filledBy;
                                @endphp
                                <tr class="text-mist-100">
                                    <td class="{{ $td }} whitespace-nowrap">{{ $seat->filled_at?->format('d M Y, H:i') }}</td>
                                    <td class="{{ $td }} whitespace-nowrap">{{ __('Table :n', ['n' => $seat->magicTable->circle->level]) }}</td>
                                    <td class="{{ $td }}"><span class="inline-grid h-7 w-7 place-items-center rounded-full bg-gold-400 font-bold text-brand-950">{{ $seat->position_no }}</span></td>
                                    <td class="{{ $td }}">
                                        <p class="font-semibold text-white">{{ $member?->username ?? $member?->name ?? '—' }}</p>
                                        <p class="text-xs text-mist-300">{{ $member?->name }} · {{ __('ID :id', ['id' => $member?->id]) }}</p>
                                    </td>
                                    <td class="{{ $td }} whitespace-nowrap tabular-nums text-white">{{ number_format((float) $seat->magicTable->circle->amount, 2) }} <small class="text-gold-200">{{ $usdt }}</small></td>
                                    <td class="{{ $td }}"><span class="whitespace-nowrap rounded-md px-2 py-0.5 font-semibold {{ $tone }}">{{ $label }}</span></td>
                                    <td class="{{ $td }} whitespace-nowrap tabular-nums font-bold {{ $seat->position_no === 3 ? 'text-[#6dff7c]' : 'text-white' }}">{{ number_format($credited, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($seats->hasPages()) <div class="border-t border-white/10 px-6 py-3">{{ $seats->links() }}</div> @endif
            @endif
        </section>

        <section class="magic-panel">
            <x-spin-border />
            <h2 class="p-5 font-semibold text-white sm:px-6">{{ __('Your seats on other tables') }}</h2>
            <p class="-mt-3 px-5 pb-4 text-sm text-mist-200 sm:px-6">{{ __('When you reach a circle you take a seat on the oldest open table of that level, in activation order. The seat amount is paid from your Main Wallet.') }}</p>
            @if ($taken->isEmpty())
                <p class="border-t border-white/10 px-6 py-8 text-center text-sm text-mist-200">{{ __('You have not taken a seat yet.') }}</p>
            @else
                <x-scroll-hint />
                <div class="magic-scroll overflow-x-auto border-t border-white/10">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="bg-white/5 text-xs font-bold uppercase tracking-wide text-mist-200">
                            <tr>@foreach ([__('Date'), __('Table'), __('Table of'), __('Your position'), __('You paid')] as $heading) <th scope="col" class="{{ $th }}">{{ $heading }}</th> @endforeach</tr>
                        </thead>
                        <tbody class="divide-y divide-white/10 text-mist-100">
                            @foreach ($taken as $seat)
                                <tr>
                                    <td class="{{ $td }} whitespace-nowrap">{{ $seat->filled_at?->format('d M Y, H:i') }}</td>
                                    <td class="{{ $td }} whitespace-nowrap">{{ __('Table :n', ['n' => $seat->magicTable->circle->level]) }}</td>
                                    <td class="{{ $td }}">{{ $seat->magicTable->user->username ?? $seat->magicTable->user->name }}</td>
                                    <td class="{{ $td }}">{{ $seat->position_no }} · {{ $goesTo[$seat->position_no][0] ?? '' }}</td>
                                    <td class="{{ $td }} whitespace-nowrap tabular-nums text-white">{{ number_format((float) $seat->magicTable->circle->amount, 2) }} <small class="text-gold-200">{{ $usdt }}</small></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <p class="rounded-xl border border-gold-400/40 bg-night-950/60 px-4 py-3 text-sm text-gold-200">{{ __('SIMULATION ONLY: no real USDT. Amounts are demo credits and not guaranteed income.') }}</p>
    </div>
</x-app-layout>
