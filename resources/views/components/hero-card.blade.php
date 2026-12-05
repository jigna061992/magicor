@props(['title', 'subtitle', 'badge', 'amount', 'note'])

{{-- The large raised card of both dashboards: one amount, the client's animation on the right, two buttons in the slot. --}}
<section {{ $attributes->merge(['class' => 'magic-raised relative overflow-hidden p-4 sm:p-6']) }} x-data>
    <x-spin-border />
    <!-- The animation fades into the card. Reduced motion: its last picture only. -->
    <picture>
        <source srcset="/images/magicor-wallet-still.webp" media="(prefers-reduced-motion: reduce)">
        <img src="/images/magicor-wallet.webp" alt="" width="505" height="336" class="magic-wallet-art pointer-events-none absolute -right-8 top-7 h-[11.9rem] w-auto max-w-none sm:right-0 sm:top-0 sm:h-[19rem]">
    </picture>

    <div class="relative flex items-start justify-between gap-2">
        <div class="flex min-w-0 items-center gap-3">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-gradient-to-br from-gold-300 to-gold-500 text-brand-950 sm:h-12 sm:w-12"><x-icon name="wallet" class="h-6 w-6" /></span>
            <div class="min-w-0">
                <h2 class="text-lg font-bold leading-tight text-white sm:text-xl">{{ $title }}</h2>
                <p class="text-sm text-mist-200">{{ $subtitle }}</p>
            </div>
        </div>
        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-gold-400/60 bg-night-950/70 px-2.5 py-1 text-xs font-bold text-gold-200">
            <span class="h-2 w-2 rounded-full bg-gold-400"></span> {{ $badge }}
        </span>
    </div>

    <p class="relative mt-5 flex flex-col sm:mt-8 sm:flex-row sm:items-baseline sm:gap-x-2 sm:pr-64">
        <span class="text-4xl font-extrabold tabular-nums text-white sm:text-5xl">{{ number_format($amount, 2) }}</span>
        <span class="text-base font-bold text-mist-100 sm:text-lg">{{ __('USDT demo') }}</span>
    </p>
    <p class="relative mt-1 max-w-[46%] text-xs leading-snug text-mist-200 sm:text-sm">{{ $note }}</p>

    <div class="relative mt-5 grid grid-cols-2 gap-3 sm:mt-10 sm:gap-4">{{ $slot }}</div>
</section>
