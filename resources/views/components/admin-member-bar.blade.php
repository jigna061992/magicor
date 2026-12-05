@props(['member'])

{{-- Shown to the admin above a member's dashboard: whose page it is, and what the admin can do with the account. --}}
<section {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gold-400/40 bg-night-950/60 px-4 py-3 text-sm']) }}>
    <p class="text-gold-200">{{ __('You are looking at the dashboard of :name. Read only.', ['name' => $member->name]) }}
        <a href="{{ route('admin.users.index') }}" class="ml-1 whitespace-nowrap font-semibold underline">{{ __('All users') }}</a></p>
    @can('updateStatus', $member)
        <div class="flex flex-wrap gap-2">
            @unless ($member->isActivated())
                <form method="POST" action="{{ route('admin.users.credits', $member) }}" data-submit-once>
                    @csrf
                    <button type="submit" class="min-h-[2.75rem] rounded-lg border border-gold-400/60 px-4 font-bold text-gold-200 hover:bg-white/10">{{ __('Give demo credits') }}</button>
                </form>
            @endunless
            <form method="POST" action="{{ route('admin.users.status', $member) }}">
                @csrf
                @method('PATCH')
                <button type="submit" onclick="return confirm(@js($member->is_active ? __('Deactivate :name?', ['name' => $member->name]) : __('Activate :name?', ['name' => $member->name])))"
                        class="min-h-[2.75rem] rounded-lg px-4 font-bold text-white {{ $member->is_active ? 'bg-rose-700 hover:bg-rose-600' : 'bg-emerald-700 hover:bg-emerald-600' }}">{{ $member->is_active ? __('Deactivate') : __('Activate') }}</button>
            </form>
        </div>
    @endcan
</section>
