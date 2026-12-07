@props(['user'])

{{--
    Top card of the member dashboard (client 2026-12-05): the client's "Crack the Circle" picture over the whole card,
    a turning circle on the right that throws out coins and notes, and the welcome text on a dark panel so it stands out.
    Decoration only (aria-hidden); movement stops with "reduce motion". Styles: resources/css/member-theme.css.
--}}
@php
// Angle, delay and kind of each piece that flies out of the circle
$pieces = collect(range(0, 17))->map(fn (int $i) => ['angle' => $i * 20 + ($i % 3) * 7, 'delay' => round(($i * 0.23) % 2.6, 2), 'note' => $i % 3 === 1]);
@endphp

<section {{ $attributes->merge(['class' => 'magic-neon member-welcome']) }}>
    <x-spin-border />
    <div class="member-welcome-bg" aria-hidden="true"></div>
    <div class="member-welcome-shade" aria-hidden="true"></div>

    <div class="money-ring" aria-hidden="true">
        <span class="money-ring-glow"></span>
        <span class="money-ring-outer"></span>
        <span class="money-ring-inner"></span>
        <span class="money-ring-core">$</span>
        @foreach ($pieces as $piece)
            <i class="money-piece {{ $piece['note'] ? 'is-note' : 'is-coin' }}" style="--a: {{ $piece['angle'] }}deg; --d: {{ $piece['delay'] }}s">@unless ($piece['note'])$@endunless</i>
        @endforeach
    </div>

    <div class="relative flex items-center gap-3 p-4 sm:gap-5 sm:p-6" x-data="copier(@js((string) $user->id))">
        <x-user-avatar :user="$user" class="magic-avatar-glow h-16 w-16 sm:h-24 sm:w-24" />
        <div class="member-welcome-text min-w-0">
            <p class="text-sm font-semibold text-white sm:text-lg">{{ __('Welcome back,') }}</p>
            <h1 class="truncate text-xl font-extrabold leading-tight sm:text-3xl"><span class="magic-title">{{ $user->name }}</span></h1>
            <p class="flex flex-wrap items-center text-sm font-medium text-white">
                {{ __('Member ID:') }}&nbsp;<strong class="text-gold-200">{{ $user->id }}</strong>
                <button type="button" @click="copy" aria-label="{{ __('Copy member ID') }}" class="-my-2 grid h-10 w-10 place-items-center rounded-xl text-gold-300 hover:bg-white/10"><x-icon name="copy" class="h-4 w-4" /></button>
                <x-status-badge :active="$user->isActivated()" />
            </p>
        </div>
    </div>
</section>
