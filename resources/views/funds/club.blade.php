@php($own = $member->is(auth()->user()))

<x-member-funds :member="$member" :summary="$summary" tab="club" :title="__('Club Fund')"
                :subtitle="__('What this member received from the Club Fund, and what their boards brought into it.')">
    <x-slot name="cards">
        <section class="mb-5 md:mb-7">
            <h2 class="mb-3 font-bold text-white sm:text-lg md:mb-4">{{ __('Received from the Club Fund') }}: <span class="tabular-nums">{{ number_format((float) $income['total'], 2) }}</span> {{ __('USDT demo') }}</h2>
            <div class="grid grid-cols-2 gap-3 md:gap-6 lg:grid-cols-4">
                @foreach ($income['rows'] as $i => $row)
                    @php($card = ['icon' => ['gift', 'user-plus', 'crown', 'chart'][$i], 'hint' => __('of :cap · :when', ['cap' => number_format((float) $row['cap']), 'when' => $row['when']])])
                    @if ($own)
                        <a href="{{ route($row['route']) }}" class="grid rounded-[1.25rem]"><x-stat-card compact :icon="$card['icon']" :label="$row['name']" :value="number_format((float) $row['received'], 2)" :hint="$card['hint']" /></a>
                    @else
                        <x-stat-card compact :icon="$card['icon']" :label="$row['name']" :value="number_format((float) $row['received'], 2)" :hint="$card['hint']" />
                    @endif
                @endforeach
            </div>
            <p class="mt-4 text-sm text-gold-200">{{ __('Amounts are up to amounts and depend on the Club Fund and number of achievers. Not guaranteed.') }}</p>
        </section>
    </x-slot>
    <section>
        <h2 class="px-5 pt-5 font-semibold text-white sm:px-6">{{ __('Brought into the Club Fund') }} <span class="text-mist-300">({{ number_format($entries->total()) }})</span></h2>
        @include('wallet.partials.ledger', ['isOut' => fn () => null, 'fixedCategory' => true])
    </section>
</x-member-funds>
