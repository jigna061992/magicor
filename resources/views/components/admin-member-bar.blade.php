@props(['member'])

{{-- Shown to the admin above a member's dashboard: whose page it is. Read only, the admin cannot change members (client 2026-12-06). --}}
<section {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gold-400/40 bg-night-950/60 px-4 py-3 text-sm']) }}>
    <p class="text-gold-200">{{ __('You are looking at the dashboard of :name. Read only: members cannot be changed by the admin.', ['name' => $member->name]) }}
        <a href="{{ route('admin.users.index') }}" class="ml-1 whitespace-nowrap font-semibold underline">{{ __('All users') }}</a></p>
</section>
