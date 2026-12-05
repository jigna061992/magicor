@props(['link', 'code', 'directs', 'sponsor' => null])

{{-- Registration link and referral code with copy and share, the same on phones and desktop. --}}
<section {{ $attributes->merge(['class' => 'magic-neon p-4 sm:p-6']) }}>
    <x-spin-border />
    <div class="flex items-center justify-between gap-3">
        <h2 class="shrink-0 font-bold text-white sm:text-lg">{{ __('Referral Link') }}</h2>
        <p class="min-w-0 truncate text-sm text-mist-200">{{ __('Directs: :count', ['count' => $directs]) }} · {{ __('Sponsor: :name', ['name' => $sponsor ?? '—']) }}</p>
    </div>
    <div class="mt-3 flex gap-2 sm:gap-3" x-data="copier(@js($link))">
        <input type="text" readonly value="{{ $link }}" aria-label="{{ __('Referral Link') }}" class="h-12 min-w-0 flex-1 truncate text-sm sm:text-base">
        <button type="button" @click="copy" aria-label="{{ __('Copy referral link') }}" class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-white to-brand-200 text-brand-800 hover:brightness-110">
            <x-icon name="copy" class="h-5 w-5" />
        </button>
        <button type="button" @click="share" aria-label="{{ __('Share referral link') }}" class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-gold-300 to-gold-500 text-brand-950 hover:brightness-110">
            <x-icon name="share" class="h-5 w-5" />
        </button>
    </div>
    <p class="mt-1 flex items-center text-sm text-mist-200" x-data="copier(@js($code))">
        {{ __('Referral code:') }}&nbsp;<strong class="font-mono text-base text-gold-300">{{ $code }}</strong>
        <button type="button" @click="copy" aria-label="{{ __('Copy referral code') }}" class="-my-1 grid h-11 w-11 place-items-center rounded-xl text-gold-300 hover:bg-white/10"><x-icon name="copy" class="h-5 w-5" /></button>
    </p>
</section>
