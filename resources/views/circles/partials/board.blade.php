{{--
    Shared circle boards (15 circles × 3 positions). Used inside Livewire views.
    Expects: $overview (CircleOverviewService::forUser), $detailsUrl (level => link). View only: boards fill automatically on joins.
    Member page only (optional): $memberMode = true, $activateUrl (payment page), $activateBlocked (why the ID cannot be activated now).
    In member mode "View circle" is locked until the circle has started; Circle 1 shows "Active" (opens the payment page) until then.
--}}
@php
    $memberMode = $memberMode ?? false;
    $activateUrl = $activateUrl ?? null;
    $activateBlocked = $activateBlocked ?? false;
    $labels = ['not_started' => __('Not started'), 'active' => __('Active'), 'rule_pending' => __('Rule Pending'), 'completed' => __('Completed')];
@endphp

<div class="grid grid-flow-dense grid-cols-2 gap-3 md:gap-x-6 md:gap-y-12 md:pt-2 md:grid-cols-[repeat(auto-fill,minmax(min(100%,17rem),1fr))]">
    @foreach ($overview as $item)
        @php
            /** @var \App\Models\Circle $circle */
            $circle = $item['circle'];
            $current = $item['current'];
            $filled = $current?->positions->whereNotNull('filled_at')->count() ?? 0;
            $nextStarted = (bool) ($overview[$loop->index + 1]['current'] ?? null);
            $upgrade = match (true) {
                $loop->last => __('Last circle'),
                $nextStarted => __('Circle :n started', ['n' => $circle->level + 1]),
                ! $current => __('Not started'),
                $current->recycle_no === 1 => __(':n of 2 positions ready', ['n' => min(2, $filled)]),
                default => __('In Recycle 1'),
            };
            $needsPayment = $memberMode && ! $current && $circle->level === 1;
            $locked = $memberMode && ! $current;
        @endphp

        <x-orb-card wire:key="circle-{{ $circle->id }}" :level="$circle->level" :name="$circle->name" :amount="number_format((float) $circle->amount)" :ribbon="$labels[$item['status']]"
                    :started="(bool) $current" :done="$item['status'] === 'completed'" :seats="$current?->seatStates() ?? []" :count="$filled" :href="$detailsUrl($circle->level)"
                    :disabled="$locked && (! $needsPayment || $activateBlocked)" :action-href="$needsPayment && ! $activateBlocked ? $activateUrl : null" :action-label="$needsPayment ? __('Active') : null">
            <dl class="w-full max-w-[16rem] space-y-1 text-sm">
                @foreach ([
                    [__('Amount'), number_format((float) $circle->amount).' USDT'],
                    [__('Positions'), __(':n of 3', ['n' => $filled])],
                    [__('Recycle'), $current?->boardLabel() ?? '—'],
                    [__('Auto-upgrade'), $upgrade],
                ] as [$term, $value])
                    <div class="flex justify-between gap-3"><dt class="text-mist-300">{{ $term }}</dt><dd class="font-semibold text-white">{{ $value }}</dd></div>
                @endforeach
            </dl>

            @if ($current)
                <ol class="mt-3 w-full max-w-[16rem] space-y-1.5 border-t border-white/10 pt-3 text-left text-xs">
                    @foreach ($current->positions as $position)
                        <li class="flex gap-2" @if ($position->outcome) title="{{ $position->outcome }} ({{ $position->rule_ref }})" @endif>
                            <span class="font-bold {{ $position->isAvailable() ? 'text-mist-300' : 'text-gold-300' }}">{{ $position->position_no }}</span>
                            @if ($position->isAvailable())
                                <span class="text-mist-300">{{ __('Available') }}</span>
                            @else
                                <span class="min-w-0 text-mist-100">{{ $position->outcome }}
                                    @if ($position->filledBy) <span class="block truncate text-mist-300">{{ __('by :name', ['name' => $position->filledBy->name]) }}@if ($position->source) · {{ $position->source->label() }}@endif</span> @endif
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="mt-3 text-xs text-mist-300">{{ $circle->level === 1 ? ($memberMode ? __('Starts after your 5 USDT payment is approved') : __('Starts when the member joins')) : __('Starts by automatic upgrade only') }}</p>
            @endif

            <span class="h-4"></span>
        </x-orb-card>
    @endforeach
</div>
