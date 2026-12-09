{{-- Manual USDT payment for activating Circle 1: QR code and wallet address to pay, then a form for the transaction details. --}}
<x-app-layout>
    <x-slot name="title">{{ __('Pay & Activate') }}</x-slot>

    <x-slot name="header">
        <x-hero :title="__('Activate Circle 1')" :subtitle="__('Pay :amount USDT to the wallet below, then submit your transaction details. Your ID is activated after the admin confirms the payment.', ['amount' => number_format($amount)])" />
    </x-slot>

    @if ($demo)
        <p class="mb-5 rounded-xl border border-sky-400/40 bg-sky-400/15 px-4 py-3 text-sm text-sky-200" role="note">
            {{ __('DEMO: this is a test payment of :amount demo USDT. No real money is used.', ['amount' => number_format($amount)]) }}
        </p>
    @endif

    @if ($obstacle)
        <section class="magic-neon mb-5 p-5 sm:p-6">
            <x-spin-border />
            <p class="text-sm text-mist-100">{{ $obstacle }}</p>
            <a href="{{ route('dashboard') }}" class="magic-button mt-4 h-11 text-sm">{{ __('Back to Dashboard') }}</a>
        </section>
    @else
        {{-- Status of the last submitted payment --}}
        @if ($latest)
            @php($state = $latest->status->value)
            <section class="magic-neon mb-5 p-4 sm:p-6" aria-live="polite">
                <x-spin-border />
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-semibold text-white">{{ __('Your last payment') }} · {{ $latest->reference() }}</h2>
                    <span class="rounded-full bg-night-950/55 px-3 py-1 text-xs font-semibold {{ $state === 'pending' ? 'text-gold-300' : ($state === 'approved' ? 'text-emerald-300' : 'text-rose-300') }}">
                        {{ __($latest->status->label()) }}
                    </span>
                </div>
                <p class="mt-2 break-all font-mono text-xs text-mist-200">{{ $latest->tx_hash }}</p>
                @if ($state === 'pending')
                    <p class="mt-2 text-sm text-mist-200">{{ __('The admin is checking your payment. You will get a notification when it is confirmed.') }}</p>
                @elseif ($state === 'rejected')
                    <p class="mt-2 text-sm text-rose-300">{{ __('Rejected') }}{{ $latest->rejection_reason ? ': '.$latest->rejection_reason : '.' }} {{ __('You can submit the correct transaction details below.') }}</p>
                @endif
            </section>
        @endif

        {{-- All cards sit in one centered column. The inline style keeps it centered even before the CSS is rebuilt. --}}
        <div class="mx-auto w-full max-w-2xl space-y-5" style="max-width: 42rem; margin-inline: auto;">

            {{-- Step 1: QR code --}}
            <section class="magic-neon p-5 text-center sm:p-6">
                <x-spin-border />
                <h2 class="font-orbitron text-lg font-bold tracking-wide text-white">{{ __('1. Send :amount USDT', ['amount' => number_format($amount)]) }}</h2>

                @if ($address === '')
                    <p class="mt-5 rounded-xl border border-white/20 bg-black/25 px-4 py-6 text-sm text-mist-200">{{ __('The payment wallet is not set up yet. Please try again later.') }}</p>
                @else
                    <div class="mx-auto mt-5 w-fit rounded-2xl bg-white p-3 shadow-[0_0_40px_rgb(253_191_45/.35)]">
                        @if ($qr)
                            <div class="h-52 w-52 sm:h-60 sm:w-60 [&>svg]:h-full [&>svg]:w-full" role="img" aria-label="{{ __('QR code of the payment wallet address') }}">{!! $qr !!}</div>
                        @else
                            <div class="grid h-52 w-52 place-items-center px-4 text-sm text-slate-700 sm:h-60 sm:w-60">{{ __('QR code is not available. Copy the address below.') }}</div>
                        @endif
                    </div>
                    <p class="mt-4 font-orbitron text-xl font-extrabold tracking-widest text-gold-300">{{ __('SCAN and Pay') }}</p>
                @endif
            </section>

            @if ($address !== '')
                {{-- Wallet address --}}
                <section class="magic-neon p-5 sm:p-6" x-data="copier(@js($address))">
                    <x-spin-border />
                    <span class="mb-2 block text-sm text-mist-200">{{ __('Wallet address (MetaMask)') }}</span>
                    <div class="flex gap-2 sm:gap-3">
                        <input type="text" readonly value="{{ $address }}" aria-label="{{ __('Payment wallet address') }}" class="h-12 min-w-0 flex-1 truncate font-mono text-sm">
                        <button type="button" @click="copy" aria-label="{{ __('Copy wallet address') }}" class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-white to-brand-200 text-brand-800 hover:brightness-110">
                            <x-icon name="copy" class="h-5 w-5" />
                        </button>
                    </div>
                </section>

                {{-- Amount to pay --}}
                <section class="magic-neon p-5 sm:p-6">
                    <x-spin-border />
                    <p class="text-xs text-mist-300">{{ __('Amount to pay') }}</p>
                    <p class="text-2xl font-bold text-white">{{ number_format($amount, 2) }} USDT</p>
                    <p class="mt-4 rounded-xl border border-amber-300/40 bg-amber-300/10 px-3 py-2 text-xs text-amber-200">
                        @if ($demo)
                            {{ __('Demo payment: send :amount test USDT on :network. No real money is used.', ['amount' => number_format($amount), 'network' => $network]) }}
                        @else
                            {{ __('Send only USDT on :network. Funds sent on another network or in another coin cannot be recovered.', ['network' => $network]) }}
                        @endif
                    </p>
                </section>
            @endif


            {{-- Step 2: transaction details --}}
            <section class="magic-neon p-5 sm:p-6">
                <x-spin-border />
                <h2 class="font-orbitron text-lg font-bold tracking-wide text-white">{{ __('2. Submit transaction details') }}</h2>

                @if ($pending)
                    <p class="mt-4 rounded-xl border border-white/20 bg-black/25 px-4 py-4 text-sm text-mist-200">{{ __('Your transaction details are submitted and waiting for admin approval. You cannot submit another payment until it is reviewed.') }}</p>
                @else
                    <form method="POST" action="{{ route('payments.store') }}" data-submit-once class="mt-4 space-y-4" novalidate>
                        @csrf

                        <label class="block">
                            <span class="mb-1 block text-sm text-mist-200">{{ __('Amount paid (USDT)') }} <span class="text-rose-300">*</span></span>
                            <input type="number" name="amount" value="{{ old('amount') }}" required min="0.01" step="0.01" inputmode="decimal" placeholder="{{ number_format($amount, 2) }}" class="w-full">
                            <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-sm text-mist-200">{{ __('Transaction hash (TxID)') }} <span class="text-rose-300">*</span></span>
                            <input type="text" name="tx_hash" value="{{ old('tx_hash') }}" required maxlength="66" autocomplete="off" spellcheck="false" placeholder="0x…" class="w-full font-mono text-sm">
                            <x-input-error :messages="$errors->get('tx_hash')" class="mt-1" />
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-sm text-mist-200">{{ __('Your wallet address (optional)') }}</span>
                            <input type="text" name="sender_wallet" value="{{ old('sender_wallet') }}" maxlength="42" autocomplete="off" spellcheck="false" placeholder="0x…" class="w-full font-mono text-sm">
                            <x-input-error :messages="$errors->get('sender_wallet')" class="mt-1" />
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-sm text-mist-200">{{ __('Note (optional)') }}</span>
                            <input type="text" name="note" value="{{ old('note') }}" maxlength="255" class="w-full">
                            <x-input-error :messages="$errors->get('note')" class="mt-1" />
                        </label>

                        <div class="flex justify-center" style="text-align: center;">
                            <button type="submit" @disabled($address === '') class="magic-button h-12 px-10 text-sm" style="padding-inline: 2.5rem;" data-busy-label="{{ __('Submitting…') }}">{{ __('Submit Payment Details') }}</button>
                        </div>
                        <p class="text-xs text-mist-300">{{ __('The transaction hash is shown in MetaMask under Activity after you send the payment.') }}</p>
                    </form>
                @endif
            </section>
        </div>

        {{-- How it works --}}
        <ol class="mt-6 grid gap-3 text-sm text-mist-200 sm:grid-cols-3">
            <li class="rounded-xl border border-white/15 bg-black/25 px-4 py-3"><b class="text-gold-300">1.</b> {{ __('Scan the QR code or copy the wallet address and send :amount USDT.', ['amount' => number_format($amount)]) }}</li>
            <li class="rounded-xl border border-white/15 bg-black/25 px-4 py-3"><b class="text-gold-300">2.</b> {{ __('Paste the transaction hash and submit it.') }}</li>
            <li class="rounded-xl border border-white/15 bg-black/25 px-4 py-3"><b class="text-gold-300">3.</b> {{ __('The admin confirms the payment, then your ID is active in Circle 1.') }}</li>
        </ol>
    @endif
</x-app-layout>