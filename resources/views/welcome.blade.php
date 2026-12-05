<x-magic-layout>
    <header class="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-4 py-5 sm:px-8">
        <a href="/" class="flex items-center gap-3">
            <img src="/images/magicor-logo-small.png" alt="" width="160" height="160" class="h-12 w-12">
            <span class="font-orbitron text-xl font-bold">MAGICOR</span>
        </a>
        <nav class="flex items-center gap-5 text-sm font-semibold">
            @auth
                <a href="{{ route(auth()->user()->homeRoute()) }}" class="hover:text-gold-300">{{ __('Dashboard') }}</a>
            @else
                <a href="{{ route('login') }}" class="hover:text-gold-300">{{ __('Login') }}</a>
                <a href="{{ route('register') }}" class="hover:text-gold-300">{{ __('Register') }}</a>
            @endauth
        </nav>
    </header>

    <main class="mx-auto grid w-full max-w-7xl flex-1 items-center gap-16 px-4 py-12 sm:px-8 lg:grid-cols-2">
        <section class="text-center lg:text-left">
            <h1 class="font-orbitron text-4xl font-bold leading-tight sm:text-5xl xl:text-6xl">{{ __('The Magic of') }} <span class="magic-title">{{ __('One Circle') }}</span></h1>
            <p class="mx-auto mt-5 max-w-lg text-lg leading-relaxed text-brand-100 lg:mx-0">{{ __('An educational simulation of 15 circles and 15 Magic Tables. Every amount is a demo credit. Nothing here is an investment, and no income is promised.') }}</p>
            <div class="mt-8 flex flex-wrap justify-center gap-4 lg:justify-start">
                @auth
                    <a href="{{ route(auth()->user()->homeRoute()) }}" class="magic-button h-14 px-8">{{ __('Open dashboard') }}</a>
                @else
                    <a href="{{ route('register') }}" class="magic-button h-14 px-8">{{ __('Register with a referral code') }}</a>
                    <a href="{{ route('login') }}" class="inline-flex h-14 items-center rounded-2xl border border-white/30 bg-night-950/40 px-8 font-semibold hover:bg-white/10">{{ __('Login') }}</a>
                @endauth
            </div>
        </section>

        <div class="magic-emblem mx-auto">
            <img src="/images/magicor-logo.png" alt="MAGICOR, the magic of one circle" width="640" height="640" class="h-56 w-56 sm:h-72 sm:w-72 xl:h-96 xl:w-96">
        </div>
    </main>

    <section class="mx-auto w-full max-w-7xl px-4 pb-14 sm:px-8">
        <ol class="grid gap-8 border-t border-white/15 pt-8 md:grid-cols-3">
            @foreach ([
                [__('One board, three positions'), __('Activate with 5 demo USDT and Circle 1 opens with three positions around it.')],
                [__('It starts again'), __('When the third position fills, the board recycles. Each recycle has its own written rule.')],
                [__('Higher circles open by themselves'), __('Two held amounts start the next circle. Nobody can buy a higher circle.')],
            ] as [$title, $text])
                <li>
                    <h2 class="font-semibold text-gold-200">{{ $title }}</h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-brand-100">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>
</x-magic-layout>
