@php($viewingOther = auth()->user()->isNot($member))

<x-app-layout>
    <x-slot name="title">{{ $circle->name }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <a href="{{ $viewingOther ? route('admin.circles.index', ['member' => $member->id]) : route('circles.index') }}" class="text-sm font-medium text-gold-300 hover:text-gold-300">&larr; {{ __('All circles') }}</a>
                <h1 class="mt-1 text-xl font-semibold text-white">{{ $circle->name }} · {{ number_format((float) $circle->amount) }} USDT <span class="text-sm font-medium text-amber-300">{{ __('demo') }}</span></h1>
                @if ($viewingOther) <p class="mt-1 text-sm text-mist-300">{{ $member->name }}</p> @endif
            </div>
            <x-simulation-badge />
        </div>
    </x-slot>

    <div class="divide-y divide-white/10 magic-panel">
        <x-spin-border />
        <dl class="grid gap-x-8 gap-y-4 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-4">
            @foreach ([
                [__('Board owner'), $member->name],
                [__('Join number'), $member->join_sequence ? '#'.$member->join_sequence : __('Not joined')],
                [__('Sponsor'), $member->sponsor?->name ?? __('No sponsor')],
                [__('Direct referrals / total downline'), $directCount.' / '.$downlineCount],
            ] as [$term, $value])
                <div class="min-w-0"><dt class="text-sm text-mist-300">{{ $term }}</dt><dd class="mt-0.5 break-words font-semibold text-white">{{ $value }}</dd></div>
            @endforeach
        </dl>

        <section class="p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold text-white">{{ $current && ! $current->is($boards->first()) ? $current->boardLabel() : __('Current board') }}</h2>
                <p class="text-sm text-mist-300">
                    {{ $current ? $current->boardLabel().' · '.$current->status->label() : ($circle->level === 1 ? __('Starts when the member joins') : __('Starts by automatic upgrade only')) }}
                </p>
            </div>
            @if ($boards->count() > 1)
                <nav class="mt-3 flex flex-wrap gap-2" aria-label="{{ __('Recycles') }}">
                    @foreach ($boards->reverse() as $tab)
                        <a href="{{ request()->fullUrlWithQuery(['recycle' => $tab->recycle_no]) }}" @if ($tab->is($current)) aria-current="page" @endif
                           class="rounded-full border px-3.5 py-1.5 text-sm font-semibold {{ $tab->is($current) ? 'border-gold-400 bg-gold-400 text-brand-950' : 'border-white/25 text-mist-100 hover:bg-white/10' }}">{{ $tab->boardLabel() }}</a>
                    @endforeach
                </nav>
            @endif
            <div class="mt-2 grid items-center gap-6 xl:grid-cols-[21rem_1fr]">
                <x-circle-orb size="min(21rem, 76vw)" :level="$circle->level" :name="$circle->name" :amount="number_format((float) $circle->amount)"
                              :ribbon="$current?->boardLabel() ?? __('Not started')" :started="(bool) $current" :seats="$current?->seatStates() ?? []" />
                <ol class="grid gap-4 md:grid-cols-3">
                    @foreach ([1, 2, 3] as $no)
                        <x-circle-position :no="$no" :position="$current?->positions->firstWhere('position_no', $no)" />
                    @endforeach
                </ol>
            </div>
            <p class="mt-4 text-sm text-mist-200">
                @if ($nextLevel === null)
                    {{ __('This is the last circle.') }}
                @elseif ($upgraded)
                    {{ __('Upgrade complete: Circle :level has started.', ['level' => $nextLevel]) }}
                @else
                    {{ __('Circle :level starts automatically when positions 1 and 2 of Recycle 1 are filled.', ['level' => $nextLevel]) }}
                @endif
            </p>
        </section>

        <section class="p-5 sm:p-6">
            <h2 class="font-semibold text-white">{{ __('Recycle history') }} <span class="text-mist-300">({{ $boards->count() }})</span></h2>
            @if ($boards->isEmpty())
                <p class="mt-3 text-sm text-mist-300">{{ __('No boards yet.') }}</p>
            @else
                <x-scroll-hint />
                <div class="mt-4 magic-scroll overflow-x-auto">
                    <table class="w-full min-w-[720px] text-left text-sm">
                        <thead class="bg-white/5 text-mist-300">
                            <tr>
                                @foreach ([__('Board'), __('Position 1'), __('Position 2'), __('Position 3'), __('Started'), __('Completed')] as $heading)
                                    <th scope="col" class="px-4 py-2.5 font-medium">{{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            @foreach ($boards as $board)
                                <tr class="align-top">
                                    <th scope="row" class="whitespace-nowrap px-4 py-3 font-semibold text-white">{{ $board->boardLabel() }}</th>
                                    @foreach ($board->positions as $position)
                                        <td class="px-4 py-3 text-mist-100">
                                            {{ $position->outcome ?? __('Empty') }}
                                            @if ($position->filledBy) <span class="block text-xs text-mist-300">{{ __('by :name', ['name' => $position->filledBy->name]) }}</span> @endif
                                            @foreach ($position->ledgerEntries as $entry)
                                                <span class="block text-xs text-mist-300">{{ number_format((float) $entry->amount) }} {{ __('demo') }} &rarr; {{ $entry->toAccount->label() }}</span>
                                            @endforeach
                                        </td>
                                    @endforeach
                                    <td class="whitespace-nowrap px-4 py-3 text-mist-200">{{ $board->started_at->format('d M Y') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-mist-200">{{ $board->completed_at?->format('d M Y') ?? __('Active') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
