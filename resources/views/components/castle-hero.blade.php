@props(['user', 'subtitle'])

{{-- Castle and greeting at the top of both dashboards. The page needs the body class has-castle (layouts/app.blade.php). An admin never activates an ID. --}}
@php
$isAdmin = $user->isSuperAdmin();
$active = $isAdmin ? $user->is_active : $user->isActivated();
@endphp

<div {{ $attributes->merge(['class' => 'castle-hero']) }}>
    <img src="/images/admin-castle.webp" alt="" width="1112" height="610" class="castle-art" fetchpriority="high">
    <div class="relative flex items-center gap-4 sm:gap-5">
        @if ($isAdmin)
            <x-glow-icon name="crown" class="h-11 w-11 sm:h-14 sm:w-14" />
        @else
            <span class="relative shrink-0">
                <x-glow-icon name="crown" class="absolute -top-6 left-1/2 h-7 w-7 -translate-x-1/2 sm:-top-8 sm:h-9 sm:w-9" />
                <x-user-avatar :user="$user" class="magic-avatar-glow h-16 w-16 sm:h-20 sm:w-20" />
            </span>
        @endif
        <div class="min-w-0">
            <h1 class="break-words text-2xl font-bold leading-tight text-white sm:text-3xl xl:text-[2.1rem]">{{ __('Welcome back,') }} <span class="magic-title">{{ $user->name }}!</span></h1>
            <p class="mt-1 text-sm text-mist-100 lg:text-lg">{{ $subtitle }}</p>
            <div class="mt-1 flex flex-wrap items-center gap-x-2 text-sm text-mist-200" x-data="copier(@js((string) $user->id))">
                <span>{{ $isAdmin ? __('Admin ID:') : __('Member ID:') }} <strong class="text-white">{{ $user->id }}</strong></span>
                <button type="button" @click="copy" aria-label="{{ $isAdmin ? __('Copy admin ID') : __('Copy member ID') }}" class="-my-2 grid h-11 w-11 place-items-center rounded-xl text-gold-300 hover:bg-white/10"><x-icon name="copy" class="h-5 w-5" /></button>
                <x-status-badge :active="$active" />
            </div>
        </div>
    </div>
</div>
