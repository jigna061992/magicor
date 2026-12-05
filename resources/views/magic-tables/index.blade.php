@php($goesTo = [1 => __('Club Fund'), 2 => __('Activation Fund'), 3 => __('Your income')])

<x-app-layout>
    <x-slot name="title">{{ __('Magic Tables') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Magic Tables')" :subtitle="__('15 global tables with three positions each. Demo credits only, not real USDT.')" />
    </x-slot>

    <div class="space-y-12">
        <div class="grid grid-flow-dense grid-cols-2 gap-3 md:gap-x-6 md:gap-y-12 md:pt-2 md:grid-cols-[repeat(auto-fill,minmax(min(100%,17rem),1fr))]">
            @foreach ($items as ['circle' => $circle, 'table' => $table, 'ahead' => $ahead])
                @php($count = $table?->positions->count() ?? 0)
                <x-orb-card :level="$circle->level" :name="__('Table :n', ['n' => $circle->level])" :amount="number_format((float) $circle->amount)"
                            :ribbon="$table ? $table->status->label() : __('Not started')" :started="(bool) $table" :done="$table && ! $table->isActive()" :count="$count"
                            :seats="$table ? collect([1, 2, 3])->mapWithKeys(fn ($no) => [$no => $no <= $count ? 'filled' : ($no === $count + 1 ? 'next' : 'empty')])->all() : []">
                    <dl class="w-full max-w-[16rem] space-y-1 text-sm">
                        @foreach ([
                            [__('Amount'), number_format((float) $circle->amount).' USDT'],
                            [__('Positions'), __(':n of 3', ['n' => $count])],
                            [__('Opened'), $table?->opened_at?->format('d M Y') ?? '—'],
                        ] as [$term, $value])
                            <div class="flex justify-between gap-3"><dt class="text-mist-300">{{ $term }}</dt><dd class="font-semibold text-white">{{ $value }}</dd></div>
                        @endforeach
                    </dl>

                    <ol class="mt-3 w-full max-w-[16rem] space-y-1.5 border-t border-white/10 pt-3 text-left text-xs">
                        @foreach ($goesTo as $no => $account)
                            @php($seat = $table?->positions->firstWhere('position_no', $no))
                            <li class="flex gap-2">
                                <span class="font-bold {{ $seat ? 'text-gold-300' : 'text-mist-300' }}">{{ $no }}</span>
                                <span class="{{ $seat ? 'text-mist-100' : 'text-mist-300' }}">{{ $account }}</span>
                                <span class="ml-auto min-w-0 truncate {{ $seat ? 'font-semibold text-white' : 'text-mist-300' }}">{{ $seat?->filledBy->name ?? __('Empty') }}</span>
                            </li>
                        @endforeach
                    </ol>

                    <p class="mt-3 max-w-[16rem] text-xs text-mist-300">
                        @if (! $table)
                            {{ __('Starts when position 1 of your first Circle :n board fills.', ['n' => $circle->level]) }}
                        @elseif (! $table->isActive())
                            {{ __('All three positions are filled.') }}
                        @elseif ($ahead)
                            {{ trans_choice(':count table is before yours in the global line.|:count tables are before yours in the global line.', $ahead) }}
                        @else
                            {{ __('Your table is next in the global line.') }}
                        @endif
                    </p>
                </x-orb-card>
            @endforeach
        </div>

        <x-how-it-works :steps="[
            [__('Your table opens'), __('When position 1 of your first board in a circle fills, the Magic Table of that level opens.')],
            [__('It fills worldwide'), __('New IDs take the next seat of the oldest open table. Your sponsor and team make no difference.')],
            [__('It closes after three'), __('The first seat goes to the Club Fund, the second to the Activation Fund and the third to your demo wallet.')],
        ]" />
    </div>
</x-app-layout>
