<x-circle-reports tab="upgrades" :title="__('Circle upgrades')" :subtitle="__('Higher circles start only by automatic upgrade. Nobody can buy one.')">
    <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-white/10 p-4 sm:px-6">
        <label><span class="mb-1 block text-sm text-mist-200">{{ __('Member') }}</span><input type="search" name="search" maxlength="100" value="{{ $search }}" placeholder="{{ __('ID, name, email or code') }}" class="w-56 text-sm"></label>
        <button type="submit" class="rounded-lg bg-gold-400 px-4 py-2 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Search') }}</button>
    </form>
    @include('placements.upgrades-list')
</x-circle-reports>
