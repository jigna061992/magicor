{{-- Sticky top bar on phones, for members and the admin. The menu button opens the sidebar (resources/js/app.js). --}}
@php($user = auth()->user())

<header data-top-bar class="magic-bar sticky top-0 z-20 border-b border-gold-400/20 md:hidden">
    <div class="grid h-16 grid-cols-[1fr_auto_1fr] items-center px-3">
        <button type="button" data-sidebar-toggle aria-controls="app-sidebar" aria-label="{{ __('Open menu') }}" class="grid h-11 w-11 place-items-center rounded-xl text-white hover:bg-white/10">
            <x-icon name="menu" class="h-7 w-7" />
        </button>

        <a href="{{ route($user->homeRoute()) }}" class="flex items-center gap-2">
            <img src="/images/admin-logo.webp" alt="" width="160" height="160" class="h-11 w-11 rounded-full">
            <span class="leading-none"><span class="magic-title block font-orbitron text-lg font-bold">MAGICOR</span>@unless ($user->isSuperAdmin()) <span class="block whitespace-nowrap text-[9px] font-semibold tracking-wide text-mist-100">{{ __('THE MAGIC OF ONE CIRCLE') }}</span> @endunless</span>
        </a>

        <div class="flex items-center justify-end">
            <a href="{{ route($user->isSuperAdmin() ? 'admin.activity.index' : 'activity.index') }}" aria-label="{{ __('Activity and notifications') }}" class="grid h-11 w-11 place-items-center rounded-xl text-white hover:bg-white/10">
                <x-icon name="bell" class="h-6 w-6" />
            </a>
            @if ($user->isSuperAdmin())
            <a href="{{ route('profile.edit') }}" aria-label="{{ __('Profile') }}" class="grid h-11 w-11 place-items-center rounded-full">
                <x-user-avatar :user="$user" class="h-9 w-9 text-sm ring-2 ring-brand-400" />
            </a>
            @endif
        </div>
    </div>
</header>
