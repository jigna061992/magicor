@props(['address' => null])

{{-- The member's own MetaMask wallet address, shown after the Referral Link (client 2026-12-07). Members without one see a note; nothing is changed. --}}
<section {{ $attributes->merge(['class' => 'magic-neon p-4 sm:p-6']) }}>
    <x-spin-border />
    <div class="flex items-center justify-between gap-3">
        <h2 class="shrink-0 font-bold text-white sm:text-lg">{{ __('My Wallet Address') }}</h2>
        <p class="min-w-0 truncate text-sm text-mist-200">{{ __('MetaMask · BNB Smart Chain') }}</p>
    </div>
    @if ($address)
        <div class="mt-3 flex gap-2 sm:gap-3" x-data="copier(@js($address))">
            <input type="text" readonly value="{{ $address }}" aria-label="{{ __('My Wallet Address') }}" class="h-12 min-w-0 flex-1 truncate font-mono text-sm sm:text-base">
            <button type="button" @click="copy" aria-label="{{ __('Copy wallet address') }}" class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-white to-brand-200 text-brand-800 hover:brightness-110">
                <x-icon name="copy" class="h-5 w-5" />
            </button>
        </div>
    @else
        <p class="mt-3 rounded-xl border border-white/20 bg-black/25 px-4 py-3 text-sm text-mist-200">{{ __('No wallet address saved for this account.') }} @if (Route::has('profile.edit')) <a href="{{ route('profile.edit') }}#wallet_address" class="font-semibold text-gold-200 underline hover:text-white">{{ __('Add it in your profile') }}</a> @endif</p>
    @endif
    <p class="mt-2 text-xs text-mist-300">{{ __('Shown for information only. No real USDT is sent to this address (simulation only).') }}</p>
</section>
