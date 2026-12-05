{{-- Top bar from md up: menu button (tablets), role badge, bell and account dropdown. Phones use x-mobile-header. --}}
<nav data-top-bar class="magic-bar sticky top-0 z-20 border-b border-gold-400/20 max-md:hidden">
    <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-3">
            <button type="button" data-sidebar-toggle aria-controls="app-sidebar" aria-label="{{ __('Open menu') }}"
                    class="rounded-md p-2 text-mist-300 hover:bg-white/10 hover:text-mist-100 lg:hidden">
                <x-icon name="menu" class="h-6 w-6" />
            </button>

            @if (Auth::user()->isSuperAdmin())
                <form method="GET" action="{{ route('admin.users.index') }}" role="search" class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-mist-100" />
                    <input type="search" name="search" maxlength="100" placeholder="{{ __('Search users...') }}" aria-label="{{ __('Search users by name, email, ID or referral code') }}" class="top-search">
                </form>
            @else
                <span class="hidden rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-gold-300 sm:inline-flex">{{ Auth::user()->role->label() }}</span>
            @endif
        </div>

        <div class="flex items-center gap-3">
            <x-simulation-badge class="hidden sm:inline-flex" />
            <a href="{{ route(Auth::user()->isSuperAdmin() ? 'admin.activity.index' : 'activity.index') }}" aria-label="{{ __('Activity and notifications') }}" class="grid h-11 w-11 place-items-center rounded-xl text-white hover:bg-white/10"><x-icon name="bell" class="h-6 w-6" /></a>

            <x-dropdown align="right" width="48">
                <x-slot name="trigger">
                    <span class="flex items-center gap-2 rounded-full py-1 pe-2 ps-1 text-sm font-medium text-mist-100 hover:bg-white/10">
                        <x-user-avatar :user="Auth::user()" class="h-9 w-9 text-sm" />
                        <span class="hidden max-w-[10rem] truncate sm:block">{{ Auth::user()->name }}</span>
                        <x-icon name="chevron-down" class="h-4 w-4 text-mist-300" />
                    </span>
                </x-slot>

                <x-slot name="content">
                    <div class="border-b border-white/10 px-4 py-2">
                        <p class="truncate text-sm font-medium text-white">{{ Auth::user()->name }}</p>
                        <p class="truncate text-xs text-mist-300">{{ Auth::user()->contactLabel() }}</p>
                    </div>

                    <x-dropdown-link :href="route('profile.edit')">
                        {{ __('Profile') }}
                    </x-dropdown-link>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="block w-full px-4 py-2 text-start text-sm leading-5 text-mist-100 hover:bg-white/10 focus:outline-none focus:bg-white/10 transition duration-150 ease-in-out">
                            {{ __('Log Out') }}
                        </button>
                    </form>
                </x-slot>
            </x-dropdown>
        </div>
    </div>
</nav>
