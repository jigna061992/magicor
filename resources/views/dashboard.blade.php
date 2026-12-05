{{-- Content after the client's phone picture of 2026-12-05 (wallet, referral link, income overview, Magic Table progress, quick actions, recent transactions), in the castle theme. Same page on phones and desktop. --}}
@php
$started = $circles->whereNotNull('current');
$top = $started->last();   // the highest circle the member has reached
$openTables = $tables->filter(fn ($item) => $item['table']?->isActive())->count();
$doneTables = $tables->filter(fn ($item) => $item['table'] && ! $item['table']->isActive())->count();
// Magic Table progress: the lowest open table, otherwise the highest finished one
$currentTable = $tables->first(fn ($item) => $item['table']?->isActive()) ?? $tables->last(fn ($item) => $item['table'] !== null);
$nextTable = $currentTable ? $tables->first(fn ($item) => $item['circle']->level === $currentTable['circle']->level + 1) : null;
$filled = $currentTable ? $currentTable['table']->positions->pluck('position_no')->all() : [];
$link = 'text-sm font-semibold text-gold-300 hover:underline';
$usdt = __('USDT demo');
$incomes = [
    ['coins', __('Total Income'), $wallet['received']],
    ['circle', __('Circle Income'), $wallet['circle']],
    ['table', __('Magic Table Income'), $wallet['table']],
    ['user-plus', __('Referral Income'), $wallet['referral']],
    ['gift', __('Value Back Bonus'), $wallet['value_back']],
    ['crown', __('Royalty Income'), $wallet['royalty']],
    ['chart', __('Salary'), $wallet['salary']],
    ['lock', __('Held for upgrade'), $wallet['held']],
];
@endphp

<x-app-layout>
    <x-slot name="title">{{ __('Dashboard') }}</x-slot>

    <x-castle-hero :user="$user" :subtitle="__('Your circles, Magic Tables and demo income at a glance.')" />

    @if ($readOnly)
        <x-admin-member-bar class="mb-5 md:mb-7" :member="$user" />
    @else
        <x-join-circle class="mb-4 md:mb-6" />
    @endif

    <div class="relative space-y-5">
        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="flex min-w-0 flex-col gap-5">
                <x-wallet-card class="flex-1" :balance="$wallet['balance']" />
                @if ($referralLink) <x-referral-card :link="$referralLink" :code="$user->referral_code" :directs="$directCount" :sponsor="$user->sponsor?->name" /> @endif
            </div>

            <x-dash-card icon="circle" :title="__('Circle overview')">
                <x-slot name="note">@if ($top) <a href="{{ $links['circles'] }}" class="{{ $link }}">{{ __('All circles') }}</a> @endif</x-slot>
                <div class="flex flex-col items-center text-center">
                    @if ($top)
                        <x-circle-orb size="16rem" :level="$top['circle']->level" :name="$top['circle']->name" :amount="number_format((float) $top['circle']->amount)"
                                      :ribbon="$top['current']->boardLabel()" :started="true" :seats="$top['current']->seatStates()" />
                        <p class="text-sm text-mist-200">{{ $top['circle']->name }} · {{ $top['current']->boardLabel() }} · {{ __(':n of 3 positions filled', ['n' => $top['current']->positions->whereNotNull('filled_at')->count()]) }}</p>
                    @else
                        <x-circle-orb size="16rem" :level="1" :name="__('Circle 1')" amount="5" :ribbon="__('Not started')" />
                        <p class="text-sm text-mist-200">{{ __('Circle 1 starts when you activate your ID.') }}</p>
                    @endif
                </div>
                <dl class="mt-5 space-y-4 border-t border-white/10 pt-4 text-sm">
                    <div>
                        <div class="flex justify-between gap-3"><dt class="text-mist-200">{{ __('Circles started') }}</dt><dd class="font-bold text-white">{{ __(':n of 15', ['n' => $started->count()]) }}</dd></div>
                        <x-progress-dots class="mt-2" :states="$circles->map(fn ($item) => $item['current'] ? 'done' : 'none')" />
                    </div>
                    <div>
                        <div class="flex justify-between gap-3"><dt class="text-mist-200">{{ __('Magic Tables') }}</dt><dd class="font-bold text-white">{{ __(':open open, :done done', ['open' => $openTables, 'done' => $doneTables]) }}</dd></div>
                        <x-progress-dots class="mt-2" :states="$tables->map(fn ($item) => match (true) { ! $item['table'] => 'none', $item['table']->isActive() => 'open', default => 'done' })" />
                    </div>
                </dl>
            </x-dash-card>
        </div>

        {{-- Main Wallet (client 2026-12-05): every income, 5% to the Company Account, 10% to the Activation Fund, the rest is the member's --}}
        <x-dash-card icon="wallet" :title="__('Main Wallet')">
            <x-slot name="note"><a href="{{ $links['wallet'] }}" class="chart-select">{{ __('All records') }} &rsaquo;</a></x-slot>
            <div class="grid grid-cols-2 gap-3.5 md:gap-5 lg:grid-cols-4">
                <x-stat-card compact icon="coins" :label="__('Total income')" :value="number_format($wallet['received'], 2)" :unit="$usdt" :hint="__('Everything you received')" />
                <x-stat-card compact icon="bank" :label="__('Company 5%')" :value="number_format($wallet['company_fee'], 2)" :unit="$usdt" :hint="__('Deducted for the Company Account')" />
                <x-stat-card compact icon="rocket" :label="__('Activation Fund 10%')" :value="number_format($wallet['activation_share'], 2)" :unit="$usdt" :hint="__('Moved to your Activation Fund')" />
                <x-stat-card compact icon="check" :label="__('Your income 85%')" :value="number_format($wallet['net'], 2)" :unit="$usdt" :hint="__('What you could withdraw')" />
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs font-bold text-gold-200">{{ __('DEMO CREDITS – NOT REAL USDT. Withdrawal is not available in this demo.') }}</p>
                <button type="button" disabled class="gold-pill cursor-not-allowed opacity-50">{{ __('Withdraw (closed)') }}</button>
            </div>
        </x-dash-card>

        <div class="grid gap-5 xl:grid-cols-2">
            <x-dash-card icon="rocket" :title="__('Activation Fund')">
                <x-slot name="note">@unless ($readOnly) <a href="{{ route('activation-fund.index') }}" class="chart-select">{{ __('Activate an ID') }} &rsaquo;</a> @endunless</x-slot>
                <div class="grid grid-cols-3 gap-3">
                    @foreach ([[__('Available'), $activationFund['balance']], [__('Received'), $activationFund['received']], [__('Used'), $activationFund['used']]] as [$label, $value])
                        <div class="rounded-xl bg-black/25 p-3"><p class="text-xs text-mist-200">{{ $label }}</p><p class="mt-1 text-lg font-bold tabular-nums text-white">{{ number_format($value, 2) }}</p></div>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-mist-200">{{ __('10% of every income, and for Circle 15 half of positions 1 and 2. It activates your own new ID or another member\'s ID.') }}</p>
                @if ($wallet['circle_held'] > 0)
                    <p class="mt-3 rounded-xl border border-gold-400/40 bg-gold-400/10 px-3 py-2 text-sm text-gold-100">{{ __('Circle income on hold: :amount demo USDT. It is released when your first direct referral activates.', ['amount' => number_format($wallet['circle_held'], 2)]) }}</p>
                @endif
            </x-dash-card>

            <x-dash-card icon="coins" :title="__('Club Fund')">
                <x-slot name="note"><a href="{{ $readOnly ? route('admin.users.club', $user) : route('funds.club') }}" class="chart-select">{{ __('View All') }} &rsaquo;</a></x-slot>
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-black/25 p-3"><p class="text-xs text-mist-200">{{ __('Club Fund of the platform') }}</p><p class="mt-1 text-lg font-bold tabular-nums text-white">{{ number_format($clubFundTotal, 2) }}</p></div>
                    <div class="rounded-xl bg-black/25 p-3"><p class="text-xs text-mist-200">{{ __('From your boards') }}</p><p class="mt-1 text-lg font-bold tabular-nums text-white">{{ number_format($clubFromBoardsTotal, 2) }}</p></div>
                </div>
                <ul class="mt-3 divide-y divide-white/10">
                    @forelse ($clubFromBoards as $entry)
                        <li class="flex items-start justify-between gap-3 py-2.5 text-sm">
                            <div class="min-w-0">
                                <p class="font-semibold text-white">{{ $entry->category->label() }} <span class="font-normal text-mist-200">· {{ $entry->circle?->name }}@if ($entry->membership) · {{ $entry->membership->boardLabel() }}@endif @if ($entry->position) · {{ __('Position :n', ['n' => $entry->position->position_no]) }}@endif</span></p>
                                <p class="truncate text-xs text-mist-200">{{ __('ID of :name', ['name' => $entry->sourceUser?->name ?? '—']) }}@if ($entry->placementEvent) · {{ $entry->placementEvent->kind->label() }} {{ $entry->placementEvent->reference() }}@endif · {{ $entry->created_at->format('d M Y, H:i') }}</p>
                            </div>
                            <p class="whitespace-nowrap font-bold tabular-nums text-brand-200">{{ number_format((float) $entry->amount, 2) }}</p>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-mist-200">{{ __('Nothing from your boards has gone to the Club Fund yet.') }}</li>
                    @endforelse
                </ul>
            </x-dash-card>
        </div>

        {{-- Every income on its own card --}}
        <x-dash-card icon="chart" :title="__('Income Overview')">
            <x-slot name="note"><a href="{{ $links['wallet'] }}" class="chart-select">{{ __('View Details') }} &rsaquo;</a></x-slot>
            <div class="grid grid-cols-2 gap-3.5 sm:grid-cols-4 md:gap-5">
                @foreach ($incomes as [$icon, $label, $amount])
                    <x-stat-card compact :icon="$icon" :label="$label" :value="number_format($amount, 2)" :unit="$usdt" />
                @endforeach
            </div>
            <p class="mt-4 text-xs font-bold text-gold-200">{{ __('DEMO CREDITS – NOT REAL USDT. Upper limits of the plan, not guaranteed income.') }}</p>
        </x-dash-card>

        <div class="grid gap-5 xl:grid-cols-2">
            <x-dash-card icon="table" :title="__('Magic Table Progress')">
                <x-slot name="note">@if ($currentTable) <span class="gold-pill !min-h-0 !py-1.5 !text-xs">{{ __('Current Table: :n', ['n' => $currentTable['circle']->level]) }}</span> @endif</x-slot>
                @if ($currentTable)
                    <div class="grid grid-cols-[auto_1fr] items-center gap-x-3 gap-y-5 sm:grid-cols-[auto_1fr_auto_auto]">
                        <div class="table-medal">
                            <span>{{ __('Table') }}</span><b>{{ $currentTable['circle']->level }}</b><small>{{ number_format((float) $currentTable['circle']->amount) }} {{ __('USDT') }}</small>
                        </div>
                        <div class="text-center">
                            <p class="text-sm font-semibold text-white">{{ __('Completed Positions') }}</p>
                            <div class="mt-2 flex justify-center gap-2">
                                @foreach (range(1, \App\Models\MagicTable::POSITIONS) as $no)
                                    @if (in_array($no, $filled, true))
                                        <x-glow-icon name="check" tone="green" class="h-10 w-10" />
                                    @else
                                        <span class="grid h-10 w-10 place-items-center rounded-full border-2 border-dashed border-white/35 text-sm font-bold text-mist-200">{{ $no }}</span>
                                    @endif
                                @endforeach
                            </div>
                            <p class="mt-1 text-xs text-mist-200">{{ __(':n of 3 filled', ['n' => count($filled)]) }}</p>
                        </div>
                        <span class="hidden text-2xl font-black text-gold-300 sm:block" aria-hidden="true">&rsaquo;&rsaquo;&rsaquo;</span>
                        <div class="text-center max-sm:col-span-2">
                            <p class="text-sm font-semibold text-white">{{ __('Next Table') }}</p>
                            @if ($nextTable)
                                <p class="mt-2 rounded-2xl border border-brand-300/60 bg-black/25 px-4 py-2 font-bold text-white">{{ __('Table :n', ['n' => $nextTable['circle']->level]) }}<small class="block text-xs font-medium text-mist-200">{{ number_format((float) $nextTable['circle']->amount) }} {{ $usdt }}</small></p>
                                <p class="mt-1 text-xs text-mist-200">{{ $nextTable['table'] ? __('Opened') : __('Not opened yet') }}</p>
                            @else
                                <p class="mt-2 text-sm text-mist-200">{{ __('Last table') }}</p>
                            @endif
                        </div>
                    </div>
                @else
                    <p class="text-sm text-mist-200">{{ __('Your first Magic Table opens when position 1 of your first Circle 1 board fills.') }}</p>
                @endif
            </x-dash-card>

            <x-dash-card icon="bolt" :title="__('Quick Actions')">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                    @foreach ([
                        ['arrow-down', 'pink', __('Deposit'), null],
                        ['arrow-up', 'green', __('Withdraw'), null],
                        ['users', 'violet', __('My Team'), $readOnly ? route('admin.referrals.index', $user) : route('referrals.index')],
                        ['rocket', 'pink', __('Activate ID'), $readOnly ? null : route('activation-fund.index')],
                        ['clock', 'gold', __('Income History'), $links['wallet']],
                    ] as [$icon, $tone, $label, $href])
                        @if ($href)
                            <a href="{{ $href }}" class="quick-tile quick-tile-{{ $tone }}"><x-glow-icon :name="$icon" :tone="$tone" class="h-9 w-9" />{{ $label }}</a>
                        @else
                            {{-- No real deposits or withdrawals in this demo --}}
                            <button type="button" aria-disabled="true" x-data @click="$dispatch('toast', @js(__('Not available yet in this demo')))" class="quick-tile quick-tile-{{ $tone }}"><x-glow-icon :name="$icon" :tone="$tone" class="h-9 w-9" />{{ $label }}</button>
                        @endif
                    @endforeach
                </div>
                <p class="mt-4 text-xs text-mist-200">{{ __('Team: :directs directs, :team in total.', ['directs' => $directCount, 'team' => $downlineCount]) }}</p>
            </x-dash-card>
        </div>

        <x-dash-card icon="clock" :title="__('Recent Records')">
            <x-slot name="note"><a href="{{ $links['wallet'] }}" class="chart-select">{{ __('View All') }} &rsaquo;</a></x-slot>
            <ul class="divide-y divide-white/10">
                @forelse ($records as $entry)
                    @php($out = $entry->fromAccount->user_id === $user->id)
                    <li class="flex items-center gap-3 py-3">
                        <x-glow-icon :name="$out ? 'arrow-up' : 'arrow-down'" :tone="$out ? 'pink' : 'green'" class="h-8 w-8" />
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-white">{{ $entry->category->label() }} <span class="text-xs font-normal text-mist-300">{{ $entry->reference() }}</span></p>
                            <p class="truncate text-xs text-mist-200">{{ $entry->description }} · {{ $entry->created_at->format('d M Y, H:i') }}</p>
                        </div>
                        <p class="whitespace-nowrap text-right font-bold tabular-nums {{ $out ? 'text-rose-300' : 'text-[#6dff7c]' }}">{{ $out ? '−' : '+' }}{{ number_format((float) $entry->amount, 2) }}<small class="block text-[11px] font-semibold text-mist-200">{{ $usdt }}</small></p>
                    </li>
                @empty
                    <li class="py-3 text-sm text-mist-200">{{ __('No records yet.') }}</li>
                @endforelse
            </ul>
        </x-dash-card>

        <x-trophy-banner :href="route('guide')" />
    </div>
</x-app-layout>
