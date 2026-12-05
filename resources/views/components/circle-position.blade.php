@props(['position' => null, 'no'])

{{-- One of the three seats of a board. --}}
<li class="rounded-xl border p-4 {{ $position ? 'ring-1 '.$position->status->badgeClasses() : 'border-dashed border-white/20 bg-white/5 text-mist-300' }}">
    <div class="flex items-center justify-between gap-2">
        <span class="text-sm font-semibold">{{ __('Position :no', ['no' => $no]) }}</span>
        <span class="text-xs font-semibold">{{ $position?->status->label() ?? __('Not started') }}</span>
    </div>
    @if ($position && ! $position->isAvailable())
        <p class="mt-3 text-sm">{{ $position->outcome }}</p>
        <dl class="mt-3 space-y-1 text-xs">
            @foreach ([
                [__('Filled by'), $position->filledBy ? $position->filledBy->name.' #'.$position->filled_by_user_id : null],
                [__('How'), $position->source?->label()],
                [__('Join number'), $position->filledBy?->join_sequence ? '#'.$position->filledBy->join_sequence : null],
                [__('When'), $position->filled_at?->format('d M Y, H:i')],
                [__('Rule source'), $position->rule_ref],
            ] as [$term, $value])
                @if ($value)
                    <div class="flex justify-between gap-3"><dt class="opacity-75">{{ $term }}</dt><dd class="min-w-0 break-words text-right font-medium">{{ $value }}</dd></div>
                @endif
            @endforeach
        </dl>
        <div class="mt-3 space-y-1 border-t border-white/20 pt-3 text-xs">
            @forelse ($position->ledgerEntries as $entry)
                <p class="flex justify-between gap-3"><span>{{ $entry->category->label() }} &rarr; {{ $entry->toAccount->label() }}</span><strong class="whitespace-nowrap">{{ number_format((float) $entry->amount) }} {{ __('demo') }}</strong></p>
            @empty
                <p>{{ __('The amount moved on with the ID to another member\'s board.') }}</p>
            @endforelse
        </div>
    @elseif ($position)
        <p class="mt-3 text-sm">{{ __('Empty. It fills when the next ID arrives.') }}</p>
    @endif
</li>
