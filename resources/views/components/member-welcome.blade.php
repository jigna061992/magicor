@props(['user'])

{{-- Top card of the member dashboard (client's phone picture, 2026-12-05): photo, welcome, member ID, and the "Dream Big, Grow Big" picture. --}}
<section {{ $attributes->merge(['class' => 'magic-neon member-welcome']) }}>
    <x-spin-border />
    <img src="/images/dream-big.webp" alt="{{ __('Dream Big, Grow Big') }}" width="640" height="468" class="member-welcome-art">
    <div class="relative flex items-center gap-3 p-4 sm:gap-5 sm:p-6" x-data="copier(@js((string) $user->id))">
        <x-user-avatar :user="$user" class="magic-avatar-glow h-16 w-16 sm:h-24 sm:w-24" />
        <div class="min-w-0 max-sm:max-w-[72%]">
            <p class="text-sm text-mist-100 sm:text-lg">{{ __('Welcome back,') }}</p>
            <h1 class="truncate text-xl font-bold leading-tight sm:text-3xl"><span class="magic-title">{{ $user->name }}</span></h1>
            <p class="flex flex-wrap items-center text-sm text-mist-100">
                {{ __('Member ID:') }}&nbsp;<strong class="text-white">{{ $user->id }}</strong>
                <button type="button" @click="copy" aria-label="{{ __('Copy member ID') }}" class="-my-2 grid h-10 w-10 place-items-center rounded-xl text-gold-300 hover:bg-white/10"><x-icon name="copy" class="h-4 w-4" /></button>
                <x-status-badge :active="$user->isActivated()" />
            </p>
        </div>
    </div>
</section>
