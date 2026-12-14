@php($user = Auth::user())

<aside id="app-sidebar"
       data-sidebar
       class="fixed inset-y-0 left-0 z-40 magic-bar flex w-64 shrink-0 -translate-x-full flex-col border-r border-gold-400/20 shadow-2xl transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 lg:shadow-none">

    <!-- Brand -->
    <div class="flex items-center justify-between gap-2 px-5 pb-3 pt-5">
        <a href="{{ route($user->homeRoute()) }}" class="sidebar-logo"><img src="/images/admin-logo.webp" alt="{{ __('MAGICOR – The Magic of One Circle') }}" width="400" height="400"></a>
        <button type="button" data-sidebar-toggle class="rounded-md p-1.5 text-mist-300 hover:bg-white/10 lg:hidden" aria-label="{{ __('Close menu') }}">
            <x-icon name="x" />
        </button>
    </div>

    <!-- Links -->
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-3">
        @if ($user->isSuperAdmin())
            <x-sidebar-link :href="route('admin.dashboard')" icon="home" :active="request()->routeIs('admin.dashboard')">{{ __('Dashboard') }}</x-sidebar-link>
            <x-sidebar-link :href="route('admin.users.index')" icon="users" :active="request()->routeIs('admin.users.*')">{{ __('Users') }}</x-sidebar-link>
            <x-sidebar-link :href="route('admin.circles.index')" icon="circle" :active="request()->routeIs('admin.circles.*')">{{ __('Circles') }}</x-sidebar-link>
            <x-sidebar-link :href="route('admin.magic-tables.index')" icon="table" :active="request()->routeIs('admin.magic-tables.*')">{{ __('Magic Tables') }}</x-sidebar-link>
            <x-sidebar-link :href="route('admin.referrals.index')" icon="share" :active="request()->routeIs('admin.referrals.*')">{{ __('Referrals') }}</x-sidebar-link>
            <x-sidebar-link :href="route('admin.payments.index')" icon="wallet" :active="request()->routeIs('admin.payments.*')">
                {{ __('Payments') }}
                @if (($pendingPayments = \App\Models\PaymentRequest::where('status', \App\Enums\PaymentStatus::Pending)->count()) > 0)
                    <span class="ml-2 rounded-full bg-gold-400 px-2 py-0.5 text-xs font-bold text-brand-950" aria-label="{{ __(':n waiting for approval', ['n' => $pendingPayments]) }}">{{ $pendingPayments }}</span>
                @endif
            </x-sidebar-link>
            <x-sidebar-link :href="route('admin.fund-transfers.index')" icon="rocket" :active="request()->routeIs('admin.fund-transfers.*', 'admin.activation-fund')">
                {{ __('Activation Fund') }}
                @if (($pendingFunds = \App\Models\FundRequest::where('status', \App\Enums\PaymentStatus::Pending)->count()) > 0)
                    <span class="ml-2 rounded-full bg-gold-400 px-2 py-0.5 text-xs font-bold text-brand-950" aria-label="{{ __(':n waiting for approval', ['n' => $pendingFunds]) }}">{{ $pendingFunds }}</span>
                @endif
            </x-sidebar-link>
            <x-sidebar-link :href="route('admin.funds.index')" icon="chart" :active="request()->routeIs('admin.funds.index')">{{ __('Fund Flow') }}</x-sidebar-link>
            <x-sidebar-group icon="coins" :label="__('Club Fund')" :open="request()->routeIs('admin.funds.club', 'admin.referral-incentive.*', 'admin.value-back.*', 'admin.royalty.*', 'admin.salary.*')">
                <x-sidebar-link :href="route('admin.funds.club')" icon="coins" :active="request()->routeIs('admin.funds.club')">{{ __('Overview') }}</x-sidebar-link>
                <x-sidebar-link :href="route('admin.referral-incentive.index')" icon="user-plus" :active="request()->routeIs('admin.referral-incentive.*')">{{ __('Referral Incentive') }}</x-sidebar-link>
                <x-sidebar-link :href="route('admin.value-back.index')" icon="gift" :active="request()->routeIs('admin.value-back.*')">{{ __('Value Back Bonus') }}</x-sidebar-link>
                <x-sidebar-link :href="route('admin.royalty.index')" icon="crown" :active="request()->routeIs('admin.royalty.*')">{{ __('Royalty') }}</x-sidebar-link>
                <x-sidebar-link :href="route('admin.salary.index')" icon="chart" :active="request()->routeIs('admin.salary.*')">{{ __('Salary') }}</x-sidebar-link>
            </x-sidebar-group>
            <x-sidebar-link :href="route('admin.circle-eligibility')" icon="badge" :active="request()->routeIs('admin.circle-eligibility')">{{ __('Circle Eligibility') }}</x-sidebar-link>
            <x-sidebar-link :href="route('admin.company')" icon="bank" :active="request()->routeIs('admin.company')">{{ __('Company Account') }}</x-sidebar-link>
            <x-sidebar-link :href="route('admin.activity.index')" icon="clock" :active="request()->routeIs('admin.activity.*')">{{ __('Circle Activity') }}</x-sidebar-link>
            <x-sidebar-link :href="route('admin.reports.index')" icon="repeat" :active="request()->routeIs('admin.reports.*')">{{ __('Circle Reports') }}</x-sidebar-link>
            <x-sidebar-link icon="cog" soon>{{ __('Settings') }}</x-sidebar-link>
        @else
            <x-sidebar-link :href="route('dashboard')" icon="home" :active="request()->routeIs('dashboard')">{{ __('Dashboard') }}</x-sidebar-link>
            <x-sidebar-link :href="route('circles.index')" icon="circle" :active="request()->routeIs('circles.*')">{{ __('My Circles') }}</x-sidebar-link>
            <x-sidebar-link :href="route('recycles.index')" icon="repeat" :active="request()->routeIs('recycles.*', 'placements.*', 'upgrades.*')">{{ __('My Recycles') }}</x-sidebar-link>
            <x-sidebar-group icon="table" :label="__('Magic Tables')" :open="request()->routeIs('magic-tables.*')">
                <x-sidebar-link :href="route('magic-tables.index')" icon="table" :active="request()->routeIs('magic-tables.index')">{{ __('My Magic Tables') }}</x-sidebar-link>
                <x-sidebar-link :href="route('magic-tables.activity')" icon="clock" :active="request()->routeIs('magic-tables.activity')">{{ __('Magic Table Activity') }}</x-sidebar-link>
            </x-sidebar-group>
            <x-sidebar-link :href="route('funds.index')" icon="chart" :active="request()->routeIs('funds.index')">{{ __('Fund Flow') }}</x-sidebar-link>
            <x-sidebar-link :href="route('wallet.index')" icon="wallet" :active="request()->routeIs('wallet.*')">{{ __('Main Wallet') }}</x-sidebar-link>
            <x-sidebar-link :href="route('withdrawals.index')" icon="arrow-up" :active="request()->routeIs('withdrawals.*')">{{ __('Withdraw') }}</x-sidebar-link>
            <x-sidebar-link :href="route('circle-eligibility.index')" icon="badge" :active="request()->routeIs('circle-eligibility.*')">{{ __('Circle Eligibility') }}</x-sidebar-link>
            <x-sidebar-link :href="route('activation-fund.index')" icon="rocket" :active="request()->routeIs('activation-fund.*')">{{ __('Activation Fund') }}</x-sidebar-link>
            <x-sidebar-link :href="route('fund-requests.index')" icon="coins" :active="request()->routeIs('fund-requests.*')">{{ __('Request Fund') }}</x-sidebar-link>
            <x-sidebar-link :href="route('referrals.index')" icon="share" :active="request()->routeIs('referrals.*')">{{ __('My Referrals') }}</x-sidebar-link>
            <x-sidebar-group icon="coins" :label="__('Club Fund')" :open="request()->routeIs('funds.club', 'referral-incentive.*', 'value-back.*', 'royalty.*', 'salary.*')">
                <x-sidebar-link :href="route('funds.club')" icon="coins" :active="request()->routeIs('funds.club')">{{ __('Overview') }}</x-sidebar-link>
                <x-sidebar-link :href="route('referral-incentive.index')" icon="user-plus" :active="request()->routeIs('referral-incentive.*')">{{ __('Referral Incentive') }}</x-sidebar-link>
                <x-sidebar-link :href="route('value-back.index')" icon="gift" :active="request()->routeIs('value-back.*')">{{ __('Value Back Bonus') }}</x-sidebar-link>
                <x-sidebar-link :href="route('royalty.index')" icon="crown" :active="request()->routeIs('royalty.*')">{{ __('Royalty') }}</x-sidebar-link>
                <x-sidebar-link :href="route('salary.index')" icon="chart" :active="request()->routeIs('salary.*')">{{ __('Salary') }}</x-sidebar-link>
            </x-sidebar-group>
            <x-sidebar-link :href="route('activity.index')" icon="clock" :active="request()->routeIs('activity.*')">{{ __('Activity History') }}</x-sidebar-link>
        @endif

        <x-sidebar-link :href="route('profile.edit')" icon="user" :active="request()->routeIs('profile.*')">{{ __('Profile') }}</x-sidebar-link>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="magic-link w-full text-left">
                <x-glow-icon name="logout" class="h-6 w-6" /> {{ __('Log out') }}
            </button>
        </form>

        <img src="/images/admin-hat.webp" alt="" width="496" height="422" loading="lazy" class="sidebar-hat">
    </nav>

    <p class="m-3 rounded-2xl border border-gold-400/30 bg-gold-400/10 px-3 py-2 text-xs text-mist-100">
        <strong class="block text-gold-200">{{ __('Simulation only') }}</strong>
        {{ __('Demo data. No real money is handled.') }}
    </p>
</aside>