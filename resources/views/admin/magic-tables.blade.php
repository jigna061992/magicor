<x-app-layout>
    <x-slot name="title">{{ __('Magic Tables') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Magic Tables')" :subtitle="__('The global line of every level, oldest table first. View only: tables fill automatically.')" />
    </x-slot>

    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card :label="__('Open tables')" :value="number_format($totals['open'])" icon="table" />
            <x-stat-card :label="__('Completed tables')" :value="number_format($totals['completed'])" icon="check" tone="green" />
            <x-stat-card :label="__('Filled positions')" :value="number_format($totals['seats'])" icon="users" tone="slate" />
        </div>

        <div class="magic-panel">
            <x-spin-border />
            <form method="GET" class="flex flex-wrap items-end gap-3 p-4 sm:px-6">
                <label>
                    <span class="mb-1 block text-sm text-mist-200">{{ __('Level') }}</span>
                    <select name="level" class="rounded-lg border-white/20 text-sm focus:border-brand-500 focus:ring-brand-500">
                        @foreach (range(1, 15) as $n)
                            <option value="{{ $n }}" @selected($circle->level === $n)>{{ __('Table :n', ['n' => $n]) }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="rounded-lg bg-gold-400 px-4 py-2 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Show') }}</button>
                <p class="py-2 text-sm text-mist-200">{{ number_format((float) $circle->amount) }} USDT {{ __('demo per position') }}</p>
            </form>

            @if ($tables->isEmpty())
                <p class="border-t border-white/10 px-6 py-10 text-center text-sm text-mist-300">{{ __('No Magic Table :n has started yet.', ['n' => $circle->level]) }}</p>
            @else
                <x-scroll-hint />
                <div class="magic-scroll overflow-x-auto border-t border-white/10">
                    <table class="w-full min-w-[820px] text-left text-sm">
                        <thead class="bg-white/5 text-mist-300">
                            <tr>
                                @foreach ([__('Line'), __('Owner'), __('Position 1 (Club Fund)'), __('Position 2 (Activation Fund)'), __('Position 3 (income)'), __('Opened'), __('Status')] as $heading)
                                    <th scope="col" class="px-4 py-2.5 font-medium first:pl-6">{{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            @foreach ($tables as $table)
                                <tr>
                                    <td class="px-4 py-3 pl-6 tabular-nums text-mist-200">{{ $tables->firstItem() + $loop->index }}</td>
                                    <th scope="row" class="px-4 py-3 font-semibold text-white">{{ $table->user->name }}<span class="block font-mono text-xs font-normal text-mist-300">{{ $table->user->referral_code }}</span></th>
                                    @foreach ([1, 2, 3] as $no)
                                        <td class="px-4 py-3 text-mist-100">{{ $table->positions->firstWhere('position_no', $no)?->filledBy->name ?? __('Empty') }}</td>
                                    @endforeach
                                    <td class="whitespace-nowrap px-4 py-3 text-mist-200">{{ $table->opened_at->format('d M Y') }}</td>
                                    <td class="px-4 py-3 font-semibold {{ $table->isActive() ? 'text-gold-300' : 'text-emerald-300' }}">{{ $table->status->label() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($tables->hasPages()) <div class="border-t border-white/10 px-6 py-3">{{ $tables->links() }}</div> @endif
            @endif
        </div>
    </div>
</x-app-layout>
