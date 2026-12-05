{{-- The confirmed rules in short. Amounts and percentages come from config, so this page follows the engine. --}}
@php
$amounts = config('magicor.circle_amounts');
$shares = ['Direct Referral Incentive' => (float) \App\Models\DirectReferralIncentiveSetting::current()->incentive_percent]
    + config('magicor.club_fund_shares') + ['Company Account' => config('magicor.company_account_percent')];
$sections = [
    [__('First board and recycles'), [
        __('First board: position 1 starts the Magic Table, position 2 returns the amount, position 3 starts Recycle 1.'),
        __('Recycle 1: position 1 is held for the next circle, position 2 starts it, position 3 starts Recycle 2.'),
        __('Recycle 2 to 21, even numbers: position 1 Club Fund, position 2 to a sponsor, position 3 the next recycle.'),
        __('Recycle 3 to 21, odd numbers: position 1 demo income, position 2 to a downline, position 3 the next recycle.'),
        __('From Recycle 22: position 1 Club Fund, position 2 demo income, position 3 the next recycle.'),
    ]],
    [__('Magic Tables'), [
        __('15 tables with the same amounts as the circles, 3 equal positions each.'),
        __('Position 1: Club Fund.'),
        __('Position 2: Activation Fund.'),
        __('Position 3: demo income of the owner.'),
    ]],
    [__('How the Club Fund divides'), array_map(fn ($name, $percent) => "{$name}: {$percent}%", array_keys($shares), $shares)],
    [__('Six demo incomes'), [
        __('Circle Income'), __('Magic Table Income'), __('Value Back Bonus'), __('Direct Referral Incentive'), __('Royalty'), __('Salary'),
        __('All amounts in the plan are upper limits, not guaranteed income.'),
    ]],
];
@endphp

<x-app-layout>
    <x-slot name="title">{{ __('Project Guide') }}</x-slot>
    <x-slot name="header"><x-hero :title="__('Project Guide')" :subtitle="__('How the MAGICOR simulation works. No real money, and no income is promised.')" /></x-slot>

    <div class="grid gap-5 lg:grid-cols-2">
        <section class="magic-panel p-5 sm:p-6 lg:col-span-2">
            <x-spin-border />
            <h2 class="text-lg font-bold text-white">{{ __('15 circles, 3 positions each') }}</h2>
            <p class="mt-1 text-sm text-mist-200">{{ __('Circle 1 is 5 demo USDT and every next circle doubles. Together: :total demo USDT.', ['total' => number_format(array_sum($amounts))]) }}</p>
            <ol class="mt-4 grid grid-cols-3 gap-2 sm:grid-cols-5 sm:gap-3">
                @foreach ($amounts as $amount)
                    <li class="rounded-xl bg-black/25 px-2 py-2.5 text-center text-sm text-mist-200">{{ __('Circle') }} {{ $loop->iteration }}<b class="block text-base text-white">{{ number_format($amount) }}</b></li>
                @endforeach
            </ol>
        </section>
        @foreach ($sections as [$title, $lines])
            <section class="magic-panel p-5 sm:p-6">
                <x-spin-border />
                <h2 class="text-lg font-bold text-white">{{ $title }}</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-mist-100 marker:text-gold-300">@foreach ($lines as $line) <li>{{ $line }}</li> @endforeach</ul>
            </section>
        @endforeach
    </div>
</x-app-layout>
