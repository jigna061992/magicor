@props(['level', 'name', 'amount', 'ribbon', 'started' => false, 'done' => false, 'seats' => [], 'count' => 0, 'href' => null, 'actionHref' => null, 'actionLabel' => null, 'disabled' => false])

{{--
    One circle or Magic Table in the grid. The slot holds the details.
    Phones: two small cards per row; tapping a card opens its details over the full row (Alpine).
    From md up: the large orb with the details always open.
--}}
@php($state = $done ? 'done' : ($started ? 'active' : 'none'))

<article {{ $attributes->merge(['class' => 'orb-cell relative flex flex-col items-center text-center', 'data-state' => $state]) }}
         x-data="{ open: false }" :class="open && 'max-md:col-span-2'">
    <h3 class="sr-only">{{ $name }}: {{ $ribbon }}</h3>

    {{-- Makes the whole card tappable on phones; links inside stay above it. --}}
    <button type="button" @click="open = ! open" :aria-expanded="open" aria-label="{{ __(':name details', ['name' => $name]) }}" class="absolute inset-0 z-[1] rounded-2xl md:hidden"></button>

    <x-circle-orb compact :level="$level" :name="$name" :amount="$amount" :ribbon="$ribbon" :started="$started" :done="$done" :seats="$seats" />

    <div class="w-full md:hidden">
        <p class="font-bold leading-tight text-white">{{ $name }}</p>
        <p class="mt-0.5 text-xs font-semibold text-mist-200">{{ $amount }} {{ __('USDT demo') }}</p>
        <x-state-badge :state="$state" class="mt-1.5">{{ $ribbon }}</x-state-badge>
        <p class="mt-1 flex items-center justify-center gap-1 text-xs text-mist-200">
            {{ __(':n of 3', ['n' => $count]) }}
            <x-icon name="chevron-down" class="h-3.5 w-3.5 text-gold-300 transition-transform" ::class="open && 'rotate-180'" />
        </p>
    </div>

    <div class="hidden w-full flex-col items-center max-md:mt-3 md:flex" :class="open && 'max-md:!flex'">
        {{ $slot }}
    </div>

    @php($button = 'relative z-[2] mt-auto inline-flex min-h-[2.75rem] items-center justify-center rounded-full border px-5 text-sm font-semibold transition max-md:w-full max-md:rounded-xl max-md:px-2 max-md:text-xs md:min-h-0 md:py-2')
    @if ($disabled)
        {{-- Locked: a circle that has not started (Circle 1 before the payment is approved, Circles 2-15 before the automatic upgrade). --}}
        <span role="link" aria-disabled="true" class="{{ $button }} cursor-not-allowed border-white/20 text-mist-300 opacity-50">
            @if ($actionLabel) {{ $actionLabel }} @else {{ __('View circle') }}&nbsp;<span aria-hidden="true">&rarr;</span> @endif
        </span>
    @elseif ($actionHref)
        {{-- Circle 1 before activation: opens the payment page. --}}
        <a href="{{ $actionHref }}" aria-label="{{ __('Activate :name', ['name' => $name]) }}" class="{{ $button }} border-gold-300 bg-gold-400 text-brand-950 hover:brightness-110">
            {{ $actionLabel }}
        </a>
    @elseif ($href)
        <a href="{{ $href }}" aria-label="{{ __('View :name', ['name' => $name]) }}" class="{{ $button }} border-gold-400/50 text-gold-200 hover:bg-gold-400 hover:text-brand-950">
            {{ __('View circle') }}&nbsp;<span aria-hidden="true">&rarr;</span>
        </a>
    @endif
</article>
