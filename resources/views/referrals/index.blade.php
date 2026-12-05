<x-app-layout>
    <x-slot name="title">{{ __('Referrals') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="break-words text-xl font-semibold text-white">{{ $tops ? __('Referral tree of :name', ['name' => $member->name]) : __('My Referrals') }}</h1>
            <p class="mt-1 text-sm text-mist-300">{{ __('Who invited whom. This is separate from circle positions.') }}</p>
        </div>
    </x-slot>

    <div class="divide-y divide-white/10 magic-panel">
        <x-spin-border />
        @if ($tops && $tops->count() > 1)
            <nav class="flex flex-wrap items-center gap-2 p-5 text-sm sm:px-6" aria-label="{{ __('Top members') }}">
                <span class="text-mist-300">{{ __('Members without a sponsor:') }}</span>
                @foreach ($tops as $top)
                    <a href="{{ route('admin.referrals.index', $top) }}" class="rounded-lg border px-3 py-1.5 font-medium {{ $top->is($member) ? 'border-brand-600 bg-white/15 text-gold-300' : 'border-white/20 text-mist-100 hover:bg-white/5' }}">{{ $top->name }}</a>
                @endforeach
            </nav>
        @endif

        <section class="p-5 sm:p-6">
            <h2 class="font-semibold text-white">{{ __('Sponsor') }}</h2>
            <dl class="mt-4 grid gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    [__('Sponsor name'), $sponsor?->name ?? __('No sponsor')],
                    [__('Sponsor referral code'), $sponsor?->referral_code ?? '—'],
                    [__('Level in the tree'), $level],
                    [__('Total downline'), $total],
                ] as [$term, $value])
                    <div class="min-w-0"><dt class="text-sm text-mist-300">{{ $term }}</dt><dd class="mt-0.5 break-words font-semibold text-white">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>

        <section class="p-5 sm:p-6">
            @include('referrals.direct', ['referrals' => $direct])
        </section>

        <section class="p-5 sm:p-6">
            <h2 class="font-semibold text-white">{{ __('Sponsor and Downline line') }}</h2>
            <p class="mt-1 text-sm text-mist-200">{{ __('Position 2 of Recycles 2 to 21 sends the ID to these members in Circle 1.') }}</p>
            <x-member-line :member="$member" :uplines="$uplines" :downlines="$downlines" class="mt-5" />
        </section>

        @if ($perLevel->isNotEmpty())
            <section class="p-5 sm:p-6">
                <h2 class="font-semibold text-white">{{ __('Downline by level') }}</h2>
                <ul class="mt-3 flex flex-wrap gap-2 text-sm">
                    @foreach ($perLevel as $n => $count)
                        <li class="rounded-lg bg-white/10 px-3 py-1.5 text-mist-100">{{ $n === 1 ? __('Level 1 (direct)') : __('Level :n', ['n' => $n]) }}: <strong class="text-white">{{ $count }}</strong></li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="p-5 sm:p-6">
            <h2 class="font-semibold text-white">{{ __('Referral tree') }}</h2>
            @if ($tree['children'])
                @if ($perLevel->keys()->max() > $depth)
                    <p class="mt-1 text-sm text-mist-300">{{ __('Showing the first :n levels.', ['n' => $depth]) }}</p>
                @endif
                <ul class="mt-4 space-y-2">
                    @foreach ($tree['children'] as $node)
                        @include('referrals.node', ['node' => $node, 'open' => true])
                    @endforeach
                </ul>
            @else
                <p class="mt-3 text-sm text-mist-300">{{ __('Nobody has joined with this referral code yet.') }}</p>
            @endif
        </section>
    </div>
</x-app-layout>
