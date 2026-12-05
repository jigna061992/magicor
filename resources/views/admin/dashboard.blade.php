{{-- Layout after the client's picture of 2026-12-04 (castle, six cards, three charts, trophy). All numbers are the real demo data. Styles: resources/css/castle-theme.css --}}
@php
$link = 'whitespace-nowrap text-sm font-semibold text-gold-300 hover:underline';
$usdt = __('USDT demo');
@endphp

<x-app-layout>
    <x-slot name="title">{{ __('Admin Dashboard') }}</x-slot>

    <x-castle-hero :user="auth()->user()" :subtitle="__('Here’s what’s happening in your Magicor demo community today.')" />

    {{-- Phones: numbers first, the list of users last. --}}
    <div class="relative grid gap-5 xl:grid-cols-12">
        <section class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 xl:col-span-12 xl:grid-cols-6" aria-label="{{ __('Platform Stats') }}">
            <x-admin-stat :href="route('admin.users.index')" icon="users" tone="violet" :label="__('Total demo users')" :card="$cards['users']" />
            <x-admin-stat :href="route('admin.users.index', ['status' => 'active'])" icon="badge" tone="gold" :label="__('Active demo users')" :card="$cards['active']" />
            <x-admin-stat :href="route('admin.activity.index')" icon="rocket" tone="pink" :label="__('Total joinings')" :card="$cards['joinings']" />
            <x-admin-stat :href="route('admin.funds.club')" icon="coins" tone="violet" :label="__('Club Fund')" :unit="$usdt" :card="$cards['club_fund']" />
            <x-admin-stat :href="route('admin.company')" icon="bank" tone="gold" :label="__('Company Account')" :unit="$usdt" :card="$cards['company']" />
            <x-admin-stat :href="route('admin.funds.index')" icon="wallet" tone="violet" :label="__('Demo income paid')" :unit="$usdt" :card="$cards['payout']" />
        </section>

        <div class="min-w-0 xl:col-span-12"><livewire:admin.dashboard-charts /></div>

        <section class="min-w-0 xl:order-5 xl:col-span-12">
            <div class="mb-3 flex items-center justify-between gap-3 md:mb-4">
                <h2 class="font-bold text-white sm:text-lg">{{ __('Where all demo credits are') }}</h2>
                <a href="{{ route('admin.funds.index') }}" class="{{ $link }}">{{ __('Open Fund Flow') }} &rarr;</a>
            </div>
            <x-platform-funds :summary="$funds" />
        </section>

        <section class="magic-neon min-w-0 p-4 sm:p-5 xl:order-1 xl:col-span-7">
            <x-spin-border />
            <div class="chart-head">
                <h2><x-glow-icon name="bolt" class="h-7 w-7" /> {{ __('Recent Activities') }}</h2>
                <a href="{{ route('admin.activity.index') }}" class="chart-select">{{ __('View All') }}</a>
            </div>
            <x-scroll-hint />
            <div class="magic-scroll overflow-x-auto rounded-xl bg-black/25">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead><tr>@foreach (['#', __('Event'), __('User'), __('Amount (demo)'), __('Date')] as $heading) <th scope="col" class="px-3 py-2.5 font-bold">{{ $heading }}</th> @endforeach</tr></thead>
                    <tbody>
                        @forelse ($events as $event)
                            @php([$icon, $tone] = $event->type->icon())
                            <tr class="hover:bg-white/5">
                                <td class="px-3 py-2 text-mist-100">{{ $loop->iteration }}</td>
                                <td class="px-3 py-2 text-white"><span class="flex items-center gap-3"><x-glow-icon :name="$icon" :tone="$tone" class="h-6 w-6" /> {{ $event->type->label() }}</span></td>
                                <td class="px-3 py-2 text-mist-100">{{ $event->user?->name ?? __('Platform') }}</td>
                                <td class="whitespace-nowrap px-3 py-2 font-semibold text-[#6dff7c]">{{ (float) $event->amount ? number_format((float) $event->amount, 2).' USDT' : '–' }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-mist-100" title="{{ $event->created_at->diffForHumans() }}">{{ $event->created_at->format('M d, Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-6 text-center text-mist-200">{{ __('Nothing has happened yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <x-trophy-banner class="xl:order-2 xl:col-span-5" :href="route('guide')" />

        <section class="magic-neon p-4 sm:p-5 xl:order-3 xl:col-span-4">
            <x-spin-border />
            <div class="chart-head"><h2><x-glow-icon name="star" class="h-7 w-7" /> {{ __('Quick Menu') }}</h2></div>
            <nav class="grid gap-3" aria-label="{{ __('Quick Menu') }}">
                @foreach ([
                    ['users', __('Manage Users'), 'admin.users.index'],
                    ['circle', __('View Fund Flow'), 'admin.funds.index'],
                    ['coins', __('Club Fund'), 'admin.funds.club'],
                    ['wallet', __('Company Account'), 'admin.company'],
                    ['table', __('View Reports'), 'admin.reports.index'],
                ] as [$icon, $label, $route])
                    <a href="{{ route($route) }}" class="neon-action"><x-color-icon :name="$icon" class="h-10 w-10" /><span class="flex-1">{{ $label }}</span><span aria-hidden="true" class="text-gold-300">&rarr;</span></a>
                @endforeach
            </nav>
        </section>

        <section class="magic-neon min-w-0 p-4 sm:p-5 xl:order-4 xl:col-span-8">
            <x-spin-border />
            <div class="chart-head">
                <h2><x-glow-icon name="users" class="h-7 w-7" /> {{ __('User Overview') }}</h2>
                <a href="{{ route('admin.users.index') }}" class="chart-select">{{ __('View All') }}</a>
            </div>
            <x-scroll-hint />
            <div class="magic-scroll overflow-x-auto">
                <table class="w-full min-w-[620px] text-left text-sm">
                    <thead class="text-xs font-bold uppercase tracking-wide">
                        <tr>@foreach ([__('User'), __('Contact'), __('Status'), __('Registered')] as $heading) <th scope="col" class="px-2 py-2.5">{{ $heading }}</th> @endforeach</tr>
                    </thead>
                    <tbody>
                        @forelse ($recentUsers as $recent)
                            <tr class="hover:bg-white/5">
                                <td class="px-2 py-2"><a href="{{ route('admin.users.dashboard', $recent) }}" class="flex items-center gap-3 font-semibold text-white hover:text-gold-300"><x-user-avatar :user="$recent" class="h-10 w-10 text-sm" /> {{ $recent->name }}</a></td>
                                <td class="px-2 py-2 text-mist-100">{{ $recent->contactLabel() }}</td>
                                <td class="px-2 py-2"><x-status-badge :active="$recent->is_active" /></td>
                                <td class="whitespace-nowrap px-2 py-2 text-mist-100">{{ $recent->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-2 py-6 text-center text-mist-200">{{ __('No users have registered yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
