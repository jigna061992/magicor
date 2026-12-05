{{-- One position of a recycle. Expects $position from RecycleOverviewService. --}}
@php
$seat = $position['seat'];
$action = $position['action'];
$landed = $position['filled'] ? $seat->landedAt : null;
$waits = $position['filled'] && $seat->waiting && ! $seat->waiting->resolved_at;
$isSponsor = $action === \App\Enums\PositionAction::SponsorPlacement;
$badge = $position['n'] ? ($isSponsor ? __('Sponsor :n', ['n' => $position['n']]) : __('Downline :n', ['n' => $position['n']])) : $action->label();
@endphp

<li class="rounded-xl border p-3.5 text-sm {{ $position['filled'] ? 'border-white/20 bg-white/5' : 'border-dashed border-white/20' }}">
    <div class="flex items-center justify-between gap-2">
        <span class="font-semibold text-white">{{ __('Position :no', ['no' => $position['no']]) }}</span>
        <span class="text-xs {{ $position['filled'] ? 'font-semibold text-emerald-300' : 'text-mist-200' }}">{{ $position['filled'] ? __('Filled · 5 USDT demo') : ($position['next'] ? __('Fills next') : __('Empty')) }}</span>
    </div>

    <p class="mt-2"><x-fund-badge :tone="$action->tone()">{{ $badge }}</x-fund-badge></p>
    <p class="mt-1.5 text-mist-100">{{ $position['outcome'] }}</p>

    @if ($position['n'] && ! $position['filled'])
        <p class="mt-1 text-xs text-mist-200">
            @if ($position['person'])
                {{ __('Now: :name', ['name' => $position['person']->name]) }}@unless ($position['person']->is_active) ({{ __('inactive: the ID goes to the next active member of the line') }}) @endunless
            @elseif ($isSponsor)
                {{ __('Nobody at this level: goes to the Company Account') }}
            @else
                {{ __('Nobody there yet: the ID will wait until someone joins at that place') }}
            @endif
        </p>
    @endif

    @if ($position['filled'])
        <div class="mt-2 space-y-1 border-t border-white/10 pt-2 text-xs text-mist-200">
            @if ($seat->filledBy) <p>{{ __('Filled by :name', ['name' => $seat->filledBy->name.' #'.$seat->filled_by_user_id]) }} · {{ $seat->filled_at->format('d M Y') }}</p> @endif

            @if ($landed)
                <p class="text-white">{{ __('ID and 5 USDT demo moved to :name: :board, position :no', ['name' => $landed->membership->user->name, 'board' => $landed->membership->boardLabel(), 'no' => $landed->position_no]) }} ({{ $landed->action->label() }})</p>
            @elseif ($waits)
                <p class="font-semibold text-rose-300">{{ __('Waiting: :reason', ['reason' => $seat->waiting->reason]) }}</p>
            @elseif (in_array($action, [\App\Enums\PositionAction::SponsorPlacement, \App\Enums\PositionAction::NextRecycle], true) && $seat->ledgerEntries->contains(fn ($entry) => $entry->toAccount->type === \App\Enums\DemoAccountType::Company))
                <p class="text-white">{{ __('No sponsor at that level: 5 USDT demo went to the Company Account') }}</p>
            @endif
        </div>
    @endif
</li>
