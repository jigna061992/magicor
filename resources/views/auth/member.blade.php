{{--
    Member login and registration, one design that fits the screen without scrolling (client 2026-12-05).
    Expects $registering; for registration also $referralCode and $sponsorFound.
--}}
@php
    $referralCode = old('referral_code', $referralCode ?? '');
    $sponsorFound = ($sponsorFound ?? false) && ! $errors->has('referral_code');

    // [name, label, type, icon, placeholder, autocomplete, max length, wide, optional]
    // Client 2026-12-11: phone number required; email and wallet address optional (the wallet can be added later in the profile)
    $fields = $registering ? [
        ['username', __('Username'), 'text', 'user', __('e.g. amit_patel'), 'username', 30, true],   // only a username, no separate full name (client 2026-12-11)
        ['phone', __('Phone number'), 'tel', 'phone', __('e.g. 9876543210'), 'tel', 20, false],
        ['email', __('Email address'), 'email', 'mail', 'you@example.com', 'email', 255, false, true],
        ['password', __('Password'), 'password', 'lock', __('At least 8 characters'), 'new-password', 255, false],
        ['password_confirmation', __('Confirm password'), 'password', 'lock', __('Repeat it'), 'new-password', 255, false],
    ] : [
        ['login', __('Username'), 'text', 'user', __('Your username'), 'username', 255, true],
        ['password', __('Password'), 'password', 'lock', __('Your password'), 'current-password', 255, true],
    ];
    $fields = array_map(fn (array $field) => $field + [8 => false], $fields);   // "optional" defaults to no
    $label = 'mb-0.5 block text-xs font-semibold';
    // Short screens (laptops, phones): no header and no footer line, so the whole form fits without scrolling
    $tall = $registering ? '[@media(max-height:820px)]:hidden' : '';
    $error = 'mt-0.5 text-xs font-medium text-rose-300';
@endphp

<x-magic-layout :title="$registering ? __('Register') : __('Login')" fixed>
    <main class="mx-auto grid min-h-0 w-full max-w-6xl flex-1 content-center items-center gap-3 px-3 py-2 sm:gap-6 sm:px-8 sm:py-3 sm:px-8 lg:grid-cols-[1fr_minmax(0,500px)] lg:gap-14">
        <!-- Branding: a small row on phones, the large logo from lg up -->
        <section class="flex items-center justify-center gap-3 lg:block lg:text-left">
            <img src="/images/magicor-logo.png" alt="MAGICOR, the magic of one circle" width="640" height="640" class="h-10 w-10 drop-shadow-[0_0_25px_rgb(253_191_45/.45)] sm:h-16 sm:w-16 lg:h-[clamp(9rem,30vh,17rem)] lg:w-auto">
            <div>
                <h1 class="font-orbitron text-xl font-bold sm:text-3xl lg:mt-4 lg:text-5xl">{{ $registering ? __('Join') : __('Enter') }} <span class="magic-title">MAGICOR</span></h1>
                <p class="hidden text-lg text-brand-100 lg:mt-3 lg:block">{{ __('The Magic of One Circle.') }}</p>
                <p class="hidden text-sm text-amber-200 lg:mt-2 lg:block">{{ __('Demo credits only. No real money.') }}</p>
            </div>
        </section>

        <!-- Card. On a very short screen only the card scrolls, never the page. -->
        <section class="magic-card w-full min-w-0 max-h-full justify-self-center overflow-y-auto p-4 sm:max-w-[500px] sm:p-6">
            <nav class="grid grid-cols-2 rounded-2xl border border-brand-300/20 bg-[#0b0826]/80 p-1" aria-label="{{ __('Login or register') }}">
                @foreach ([['login', __('Login'), ! $registering], ['register', __('Register'), $registering]] as [$route, $tab, $active])
                    <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                       class="rounded-xl py-2 text-center text-sm font-semibold transition {{ $active ? 'bg-gradient-to-r from-brand-600 to-brand-600 text-white shadow-lg shadow-brand-700/40' : 'text-brand-200/70 hover:text-white' }}">{{ $tab }}</a>
                @endforeach
            </nav>

            <header class="mt-3 flex items-center gap-3 {{ $tall }}">
                <span class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-600 to-brand-500 shadow-lg shadow-brand-700/40 sm:flex">
                    <x-icon :name="$registering ? 'user-plus' : 'user'" class="h-6 w-6" />
                </span>
                <div>
                    <h2 class="text-lg font-bold sm:text-xl">{{ $registering ? __('Create your ID') : __('Welcome back') }}</h2>
                    <p class="text-xs text-brand-200/80 sm:text-sm">{{ $registering ? __('Email and wallet address are optional.') : __('Log in with your username and password.') }}</p>
                </div>
            </header>

            @if (session('status')) <p role="status" class="mt-3 text-sm font-medium text-emerald-300">{{ session('status') }}</p> @endif

            <form method="POST" action="{{ route($registering ? 'register' : 'login') }}" class="mt-3 grid grid-cols-2 gap-x-2.5 gap-y-2 sm:gap-x-3" data-submit-once data-match-passwords="{{ __('The passwords do not match.') }}">
                @csrf

                @foreach ($fields as [$name, $text, $type, $icon, $placeholder, $autocomplete, $max, $wide, $optional])
                    <div class="{{ $wide ? 'col-span-2' : 'col-span-1' }}">
                        <label for="{{ $name }}" class="{{ $label }}">{{ $text }} @if ($optional ?? false) <span class="font-normal text-brand-200/70">({{ __('optional') }})</span> @endif</label>
                        <div class="relative">
                            <x-icon :name="$icon" class="pointer-events-none absolute left-3 top-2.5 h-5 w-5 text-brand-300" />
                            <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" placeholder="{{ $placeholder }}" autocomplete="{{ $autocomplete }}" maxlength="{{ $max }}" @unless ($optional ?? false) required @endunless
                                   @if ($type !== 'password') value="{{ old($name) }}" @elseif ($registering) minlength="8" @endif
                                   @if ($name === 'phone') inputmode="tel" pattern="[+]?[0-9 ()\-]{10,20}" title="{{ __('10 to 15 digits') }}" @endif
                                   @if ($name === 'username') minlength="3" pattern="[A-Za-z0-9_.]+" title="{{ __('Letters, numbers, dots and underscores') }}" @endif
                                   @error($name) aria-invalid="true" aria-describedby="{{ $name }}_error" @enderror
                                   class="magic-input !h-10 !pl-10 !text-sm sm:!text-base">
                        </div>
                        @error($name) <p id="{{ $name }}_error" role="alert" class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                @endforeach

                @if ($registering)
                    <div class="col-span-2" x-data="{
                            address: @js(old('wallet_address', '')), note: '',
                            async connect() {
                                if (! window.ethereum) { this.note = @js(__('MetaMask is not installed in this browser. Type the address instead.')); return; }
                                try {
                                    const [account] = await window.ethereum.request({ method: 'eth_requestAccounts' });
                                    this.address = (account ?? '').toLowerCase(); this.note = '';
                                } catch { this.note = @js(__('MetaMask did not share an address.')); }
                            } }">
                        <label for="wallet_address" class="{{ $label }}">{{ __('MetaMask wallet address') }} <span class="font-normal text-brand-200/70">({{ __('optional, can be added later in your profile') }})</span></label>
                        <div class="flex gap-2">
                            <div class="relative min-w-0 flex-1">
                                <x-icon name="wallet" class="pointer-events-none absolute left-3 top-2.5 h-5 w-5 text-brand-300" />
                                <input id="wallet_address" name="wallet_address" type="text" x-model="address" placeholder="0x…" maxlength="42" spellcheck="false" autocomplete="off"
                                       pattern="0x[A-Fa-f0-9]{40}" title="{{ __('0x followed by 40 letters and numbers') }}"
                                       @error('wallet_address') aria-invalid="true" aria-describedby="wallet_address_error" @enderror class="magic-input !h-10 !pl-10 font-mono !text-xs sm:!text-sm">
                            </div>
                            <button type="button" @click="connect" class="shrink-0 rounded-xl border border-amber-300/60 bg-[#0b0826]/80 px-2.5 text-xs font-semibold text-amber-200 hover:bg-amber-300/10 sm:px-3 sm:text-sm"><span class="sm:hidden">{{ __('MetaMask') }}</span><span class="max-sm:hidden">{{ __('Connect MetaMask') }}</span></button>
                        </div>
                        <p x-show="note" x-text="note" class="{{ $error }}"></p>
                        @error('wallet_address') <p id="wallet_address_error" role="alert" class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div class="col-span-2">
                        <label for="referral_code" class="{{ $label }}">{{ __('Sponsor / Referral code') }}</label>
                        <div class="relative">
                            <x-icon name="user-plus" class="pointer-events-none absolute left-3 top-2.5 h-5 w-5 text-brand-300" />
                            <input id="referral_code" name="referral_code" type="text" value="{{ $referralCode }}" placeholder="MAG-XXXXXX" maxlength="32" autocomplete="off" spellcheck="false" required
                                   class="magic-input !h-10 !pl-10 !text-sm uppercase placeholder:normal-case sm:!text-base" aria-describedby="referral_code_help referral_code_error" @readonly($sponsorFound)>
                        </div>
                        <p id="referral_code_help" class="mt-0.5 flex items-center gap-1.5 text-xs text-brand-200/80 {{ $sponsorFound ? '' : $tall }}">
                            @if ($sponsorFound) <x-icon name="check" class="h-4 w-4 text-emerald-400" /> {{ __('Joining with a referral link') }} @else {{ __('Ask the member who invited you for their code.') }} @endif
                        </p>
                        <p id="referral_code_error" role="alert" class="{{ $error }}">{{ $errors->first('referral_code') ?: ($referralCode !== '' && ! $sponsorFound && $errors->isEmpty() ? __(\App\Services\Referral\ReferralCodeService::INVALID) : '') }}</p>
                    </div>
                @else
                    <div class="col-span-2 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <label class="flex items-center gap-2 text-brand-100">
                            <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="rounded border-brand-300/40 bg-[#0b0826] text-brand-600 focus:ring-brand-400"> {{ __('Remember me') }}
                        </label>
                        <a href="{{ route('password.request') }}" class="font-semibold text-brand-100 underline hover:text-white">{{ __('Forgot password?') }}</a>
                    </div>
                    <p class="col-span-2 text-xs text-brand-200/70">{{ __('Registered before usernames existed? Use your email address instead.') }}</p>
                @endif

                <button type="submit" data-busy-label="{{ __('Please wait…') }}" class="magic-button col-span-2 mt-1 h-11 w-full text-base">{{ $registering ? __('Register') : __('Login') }}</button>
            </form>

            <p class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-brand-300/15 pt-3 text-xs text-brand-200/80 {{ $tall }}">
                <span>{{ __('Next: activate your ID with 5 demo USDT (not real money).') }}</span>
                <button type="button" data-intro-replay class="font-semibold text-gold-200 hover:underline">{{ __('Replay intro') }}</button>
            </p>
        </section>
    </main>
</x-magic-layout>
