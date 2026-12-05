{{-- Member login and registration, one design. Expects $registering; for registration also $referralCode and $sponsorFound. --}}
@php
    $referralCode = old('referral_code', $referralCode ?? '');
    $sponsorFound = ($sponsorFound ?? false) && ! $errors->has('referral_code');
    $steps = [$registering ? __('Create your account') : __('Log in'), __('Activate your ID'), __('You are in Circle 1')];

    // [name, label, type, icon, placeholder, autocomplete, max length]
    $fields = $registering ? [
        ['name', __('Full name'), 'text', 'user', __('Your name'), 'name', 100],
        ['email', __('Email address'), 'email', 'mail', 'you@example.com', 'username', 255],
        ['password', __('Password'), 'password', 'lock', __('At least 8 characters'), 'new-password', 255],
        ['password_confirmation', __('Confirm password'), 'password', 'lock', __('Repeat the password'), 'new-password', 255],
    ] : [
        ['email', __('Email address'), 'email', 'mail', 'you@example.com', 'username', 255],
        ['password', __('Password'), 'password', 'lock', __('Your password'), 'current-password', 255],
    ];
@endphp

<x-magic-layout :title="$registering ? __('Register') : __('Login')">
    <main class="mx-auto grid w-full max-w-7xl flex-1 items-center gap-10 px-4 py-10 sm:px-8 lg:grid-cols-[1fr_480px] lg:gap-16">
        <!-- Branding -->
        <section class="text-center lg:text-left">
            <img src="/images/magicor-logo.png" alt="MAGICOR, the magic of one circle" width="640" height="640" class="mx-auto h-40 w-40 drop-shadow-[0_0_35px_rgb(253_191_45/.45)] sm:h-52 sm:w-52 lg:mx-0 lg:h-72 lg:w-72">
            <h1 class="mt-5 font-orbitron text-4xl font-bold sm:text-5xl xl:text-6xl">
                {{ $registering ? __('Join') : __('Enter') }} <span class="magic-title">MAGICOR</span>
            </h1>
            <p class="mx-auto mt-4 max-w-md text-lg leading-relaxed text-brand-100 lg:mx-0">
                {{ __('The Magic of One Circle.') }}
            </p>
            <ul class="mt-6 hidden flex-wrap justify-center gap-3 text-sm font-semibold sm:flex lg:justify-start">
                @foreach ([['circle', __('15 circles')], ['user', __('One email, one ID')], ['info', __('Demo credits only')]] as [$icon, $label])
                    <li class="flex items-center gap-2 rounded-xl border border-brand-300/25 bg-[#0d0a30]/70 px-3.5 py-2.5">
                        <x-icon :name="$icon" class="h-5 w-5 text-amber-300" /> {{ $label }}
                    </li>
                @endforeach
            </ul>
        </section>

        <!-- Card -->
        <section class="magic-card w-full min-w-0 justify-self-center p-5 sm:max-w-[480px] sm:p-7">
            <nav class="grid grid-cols-2 rounded-2xl border border-brand-300/20 bg-[#0b0826]/80 p-1" aria-label="{{ __('Login or register') }}">
                @foreach ([['login', __('Login'), ! $registering], ['register', __('Register'), $registering]] as [$route, $label, $active])
                    <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                       class="rounded-xl py-2.5 text-center text-sm font-semibold transition {{ $active ? 'bg-gradient-to-r from-brand-600 to-brand-600 text-white shadow-lg shadow-brand-700/40' : 'text-brand-200/70 hover:text-white' }}">{{ $label }}</a>
                @endforeach
            </nav>

            <header class="mt-6 flex items-center gap-3.5">
                <span class="flex h-[52px] w-[52px] shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-600 to-brand-500 shadow-lg shadow-brand-700/40">
                    <x-icon :name="$registering ? 'user-plus' : 'user'" class="h-7 w-7" />
                </span>
                <div>
                    <h2 class="text-xl font-bold sm:text-2xl">{{ $registering ? __('Create your ID') : __('Welcome back') }}</h2>
                    <p class="text-sm text-brand-200/80">{{ $registering ? __('All fields are required.') : __('Log in with your email and password.') }}</p>
                </div>
            </header>

            @if (session('status')) <p role="status" class="mt-5 text-sm font-medium text-emerald-300">{{ session('status') }}</p> @endif

            <form method="POST" action="{{ route($registering ? 'register' : 'login') }}" class="mt-6 space-y-4" data-submit-once data-match-passwords="{{ __('The passwords do not match.') }}">
                @csrf

                @foreach ($fields as [$name, $label, $type, $icon, $placeholder, $autocomplete, $max])
                    <div>
                        <label for="{{ $name }}" class="mb-2 block text-sm font-semibold">{{ $label }}</label>
                        <div class="relative">
                            <x-icon :name="$icon" class="pointer-events-none absolute left-3.5 top-3.5 h-5 w-5 text-brand-300" />
                            <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" placeholder="{{ $placeholder }}" autocomplete="{{ $autocomplete }}" maxlength="{{ $max }}" required
                                   @if ($type !== 'password') value="{{ old($name) }}" @elseif ($registering) minlength="8" @endif
                                   @error($name) aria-invalid="true" aria-describedby="{{ $name }}_error" @enderror
                                   class="magic-input">
                        </div>
                        @error($name) <p id="{{ $name }}_error" role="alert" class="mt-1 text-sm font-medium text-rose-300">{{ $message }}</p> @enderror
                    </div>
                @endforeach

                @if ($registering)
                    <div>
                        <label for="referral_code" class="mb-2 block text-sm font-semibold">{{ __('Sponsor / Referral code') }}</label>
                        <div class="relative">
                            <x-icon name="user-plus" class="pointer-events-none absolute left-3.5 top-3.5 h-5 w-5 text-brand-300" />
                            <input id="referral_code" name="referral_code" type="text" value="{{ $referralCode }}" placeholder="MAG-XXXXXX" maxlength="32" autocomplete="off" spellcheck="false" required
                                   class="magic-input uppercase placeholder:normal-case" aria-describedby="referral_code_help referral_code_error" @readonly($sponsorFound)>
                        </div>
                        <p id="referral_code_help" class="mt-2 flex items-center gap-1.5 text-sm text-brand-200/80">
                            @if ($sponsorFound)
                                <x-icon name="check" class="h-4 w-4 text-emerald-400" /> {{ __('Joining with a referral link') }}
                            @else
                                {{ __('Ask the member who invited you for their code.') }}
                            @endif
                        </p>
                        <p id="referral_code_error" role="alert" class="mt-1 text-sm font-medium text-rose-300">{{ $errors->first('referral_code') ?: ($referralCode !== '' && ! $sponsorFound && $errors->isEmpty() ? __(\App\Services\Referral\ReferralCodeService::INVALID) : '') }}</p>
                    </div>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                        <label class="flex items-center gap-2 text-brand-100">
                            <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="rounded border-brand-300/40 bg-[#0b0826] text-brand-600 focus:ring-brand-400"> {{ __('Remember me') }}
                        </label>
                        <a href="{{ route('password.request') }}" class="font-semibold text-brand-100 underline hover:text-white">{{ __('Forgot password?') }}</a>
                    </div>
                @endif

                <button type="submit" data-busy-label="{{ __('Please wait…') }}" class="magic-button h-14 w-full text-base">{{ $registering ? __('Register') : __('Login') }}</button>
            </form>

            <ol class="mt-4 space-y-2.5 border-t border-brand-300/15 pt-5 text-sm">
                @foreach ($steps as $i => $step)
                    <li class="flex items-center gap-3">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg border border-brand-400/50 bg-brand-900/60 text-xs font-bold">{{ $i + 1 }}</span>
                        {{ $step }} @if ($i === 1) <span class="text-xs text-brand-200/70">({{ __('5 demo USDT, not real money') }})</span> @endif
                    </li>
                @endforeach
            </ol>
        </section>
    </main>
</x-magic-layout>
