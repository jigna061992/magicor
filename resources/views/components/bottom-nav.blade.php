{{-- Tab bar on phones. The admin has other pages; their profile is behind the picture in the top bar. --}}
@php
$tabs = auth()->user()->isSuperAdmin() ? [
    ['admin.dashboard', 'home', __('Home'), ['admin.dashboard']],
    ['admin.users.index', 'users', __('Users'), ['admin.users.*']],
    ['admin.circles.index', 'circle', __('Circles'), ['admin.circles.*']],
    ['admin.magic-tables.index', 'table', __('Tables'), ['admin.magic-tables.*']],
    ['admin.funds.index', 'chart', __('Funds'), ['admin.funds.*', 'admin.company']],
] : [
    ['dashboard', 'home', __('Home'), ['dashboard']],
    ['magic-tables.index', 'table', __('Magic Tables'), ['magic-tables.*']],
    ['referrals.index', 'users', __('My Team'), ['referrals.*']],
    ['wallet.index', 'wallet', __('Wallet'), ['wallet.*', 'withdrawals.*', 'activation-fund.*']],
    ['profile.edit', 'user', __('Profile'), ['profile.*']],
];
@endphp
<nav class="magic-tabbar fixed inset-x-0 bottom-0 z-20 md:hidden" aria-label="{{ __('Main pages') }}">
    <ul class="mx-auto grid max-w-lg grid-cols-5 gap-1 px-2 py-2">
        @foreach ($tabs as [$route, $icon, $label, $patterns])
            @php($active = request()->routeIs(...$patterns))
            <li>
                <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                   class="flex h-14 flex-col items-center justify-center gap-1 rounded-2xl text-xs font-semibold {{ $active ? 'magic-tab-active text-white' : 'text-mist-200 hover:bg-white/5' }}">
                    <x-icon :name="$icon" class="h-6 w-6" />
                    {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
