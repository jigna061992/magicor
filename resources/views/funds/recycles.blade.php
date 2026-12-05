@php
$current = $overview['current'];
$rows = $overview['rows'];
$boardName = fn (int $no) => $no === 0 ? __('First board') : __('Recycle :n', ['n' => $no]);
$currentPage = $current === null ? 1 : intdiv($current, $rows->perPage()) + 1;
@endphp

<x-member-funds :member="$member" :summary="$summary" tab="recycles" :title="__('Circle 1 Recycles')"
                :subtitle="__('What each of the three positions did, and what the next ones will do. 5 USDT demo per position.')">

    <section class="flex flex-wrap items-center justify-between gap-3 p-5 sm:px-6">
        <p class="text-sm text-mist-100">
            @if ($current === null)
                {{ __('Circle 1 has not been joined yet. These are the rules of every recycle.') }}
            @else
                {{ __('Now on') }} <strong class="text-white">{{ $boardName($current) }}</strong> · {{ trans_choice(':count board completed|:count boards completed', $overview['completed']) }}
            @endif
        </p>
        @if ($current !== null)
            <a href="{{ ($currentPage === $rows->currentPage() ? '' : $rows->url($currentPage)).'#recycle-'.$current }}" class="rounded-full bg-gold-400 px-4 py-2 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Go to :board', ['board' => $boardName($current)]) }}</a>
        @endif
    </section>

    <ol class="divide-y divide-white/10">
        @foreach ($rows as $row)
            @php($isCurrent = $row['recycle'] === $current)
            <li id="recycle-{{ $row['recycle'] }}" class="scroll-mt-4 p-5 sm:px-6 {{ $isCurrent ? 'bg-white/15' : '' }}">
                <div class="grid gap-3 xl:grid-cols-[9rem_1fr] xl:gap-6">
                    <div class="flex items-baseline gap-3 xl:block">
                        <h2 class="text-lg font-bold text-white">{{ $boardName($row['recycle']) }}</h2>
                        <p class="text-sm {{ $isCurrent ? 'font-bold text-gold-300' : 'text-mist-300' }}">
                            {{ $row['board'] ? $row['board']->status->label() : __('Not started') }}
                            @if ($row['board']?->completed_at) <span class="xl:block">{{ $row['board']->completed_at->format('d M Y') }}</span> @endif
                        </p>
                    </div>
                    <ol class="grid gap-3 md:grid-cols-3">
                        @foreach ($row['positions'] as $position)
                            @include('funds.partials.recycle-position')
                        @endforeach
                    </ol>
                </div>
            </li>
        @endforeach
    </ol>

    <p class="px-5 py-4 text-sm text-mist-200 sm:px-6">{{ __('From Recycle 22 the same rule repeats without end: Club Fund, your income, next recycle.') }}</p>

    @if ($rows->hasPages()) <div class="px-5 py-3 sm:px-6">{{ $rows->links() }}</div> @endif
</x-member-funds>
