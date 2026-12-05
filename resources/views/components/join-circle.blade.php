{{-- The only way into the circles: the 5 USDT demo activation. Hidden once the ID is active. --}}
@php($member = auth()->user())
@unless ($member->isActivated())
    @php($obstacle = app(\App\Services\Referral\MemberJoinService::class)->joinObstacle($member))
    <section {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-between gap-4 magic-neon p-5 sm:p-6']) }}>
        <x-spin-border />
        <div class="min-w-0 max-w-xl">
            <h2 class="font-semibold text-white">{{ __('ID Pending Activation') }}</h2>
            <p class="mt-1 text-sm text-mist-200">{{ $obstacle ?? __('5 demo USDT are taken from your demo balance. You get your own Circle 1 board with three positions, and your ID takes the next free position on your sponsor\'s board. Not real USDT.') }}</p>
        </div>
        <form method="POST" action="{{ route('circles.join') }}" data-submit-once>
            @csrf
            <button type="submit" @disabled($obstacle) onclick="return confirm(@js(__('Activate your ID with 5 demo USDT? This can be done only once.')))" class="magic-button h-12 text-sm">{{ __('ACTIVATE ID – 5 USDT (DEMO)') }}</button>
        </form>
    </section>
@endunless
