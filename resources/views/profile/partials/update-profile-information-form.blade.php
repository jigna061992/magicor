<section>
    <header>
        <h2 class="text-lg font-medium text-white">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-mist-200">
            {{ __('Update your name, phone number and email address. Your sponsor, referral code and a saved wallet address are permanent.') }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="phone" :value="__('Phone number')" />
            <x-text-input id="phone" name="phone" type="tel" inputmode="tel" maxlength="20" class="mt-1 block w-full" :value="old('phone', $user->phone)" :required="$user->phone !== null" autocomplete="tel" placeholder="9876543210" />
            <x-input-error class="mt-2" :messages="$errors->get('phone')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email') . ' (' . __('optional') . ')'" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" autocomplete="email" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-white">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-mist-200 hover:text-white rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-emerald-300">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div>
            <x-input-label for="wallet_address" :value="__('MetaMask wallet address')" />
            @if ($user->wallet_address)
                <x-text-input id="wallet_address" type="text" class="mt-1 block w-full font-mono" :value="$user->wallet_address" readonly />
                <p class="mt-1 text-xs text-mist-300">{{ __('Saved. A wallet address cannot be changed.') }}</p>
            @else
                <div class="mt-1 flex gap-2" x-data="{
                        address: @js(old('wallet_address', '')), note: '',
                        async connect() {
                            if (! window.ethereum) { this.note = @js(__('MetaMask is not installed in this browser. Type the address instead.')); return; }
                            try {
                                const [account] = await window.ethereum.request({ method: 'eth_requestAccounts' });
                                this.address = (account ?? '').toLowerCase(); this.note = '';
                            } catch { this.note = @js(__('MetaMask did not share an address.')); }
                        } }">
                    <input id="wallet_address" name="wallet_address" type="text" x-model="address" placeholder="0x…" maxlength="42" spellcheck="false" autocomplete="off"
                           pattern="0x[A-Fa-f0-9]{40}" title="{{ __('0x followed by 40 letters and numbers') }}" class="block min-w-0 flex-1 rounded-md border-white/20 font-mono text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <button type="button" @click="connect" class="shrink-0 rounded-xl border border-amber-300/60 px-3 text-sm font-semibold text-amber-200 hover:bg-amber-300/10">{{ __('Connect MetaMask') }}</button>
                    <p x-show="note" x-text="note" class="text-sm text-rose-300"></p>
                </div>
                <p class="mt-1 text-xs text-mist-300">{{ __('Optional. Once saved it cannot be changed. Shown for information only: no real USDT is sent (simulation only).') }}</p>
            @endif
            <x-input-error class="mt-2" :messages="$errors->get('wallet_address')" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    data-autohide="2000"
                    class="text-sm text-mist-200"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
