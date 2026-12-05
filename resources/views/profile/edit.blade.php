<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <x-user-avatar :user="$user" class="magic-avatar-glow h-16 w-16 text-xl" />
            <div class="min-w-0">
                <h1 class="text-xl text-white">{{ __('Profile') }}</h1>
                <p class="truncate text-sm text-mist-200">{{ $user->name }}</p>
            </div>
        </div>
    </x-slot>

    <div>
        <div class="space-y-6">
            <div class="p-4 sm:p-8 magic-panel">
                <x-spin-border />
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 magic-panel">
                <x-spin-border />
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 magic-panel">
                <x-spin-border />
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
