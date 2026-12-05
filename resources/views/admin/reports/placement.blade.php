<x-circle-reports tab="placements" :title="$event->reference()" :subtitle="__(':kind of :name, :date', ['kind' => $event->kind->label(), 'name' => $event->owner->name, 'date' => $event->created_at->format('d M Y, H:i')])">
    <div class="divide-y divide-white/10">
        <dl class="grid grid-cols-2 gap-x-8 gap-y-5 p-5 sm:p-6 lg:grid-cols-4">
            @foreach ([
                [__('ID sent on'), $event->owner->name.' #'.$event->owner_id],
                [__('Position filled by'), $event->incomingUser ? $event->incomingUser->name.' #'.$event->incoming_user_id : '—'],
                [__('Destination'), $event->targetLabel().($event->destinationOwner ? ': '.$event->destinationOwner->name.' #'.$event->destination_owner_id : '')],
                [__('Amount'), number_format((float) $event->amount).' USDT '.__('demo')],
                [__('Circle'), $event->circle->name],
                [__('Processed'), $event->processed_at?->format('d M Y, H:i') ?? '—'],
                [__('Event key'), $event->event_key],
            ] as [$term, $value])
                <div class="min-w-0"><dt class="text-sm text-mist-200">{{ $term }}</dt><dd class="mt-0.5 break-words font-semibold text-white">{{ $value }}</dd></div>
            @endforeach
            <div><dt class="text-sm text-mist-200">{{ __('Status') }}</dt><dd class="mt-1"><x-fund-badge :tone="$event->status->tone()">{{ $event->status->label() }}</x-fund-badge></dd></div>
            @if ($event->reason) <div class="col-span-full"><dt class="text-sm text-mist-200">{{ __('Reason') }}</dt><dd class="mt-0.5 text-white">{{ $event->reason }}</dd></div> @endif
        </dl>

        @foreach ([[__('Source board'), $source], [__('Destination board'), $destination]] as [$heading, $board])
            @if ($board)
                <section class="p-5 sm:p-6">
                    <h2 class="font-semibold text-white">{{ $heading }}: <a href="{{ route('admin.circles.show', [$board->user_id, $board->circle->level, 'recycle' => $board->recycle_no]) }}" class="text-gold-300 hover:underline">{{ $board->user->name }} · {{ $board->circle->name }} · {{ $board->boardLabel() }}</a></h2>
                    <ol class="mt-4 grid gap-4 md:grid-cols-3">
                        @foreach ($board->positions as $position) <x-circle-position :no="$position->position_no" :position="$position" /> @endforeach
                    </ol>
                </section>
            @endif
        @endforeach

        <section class="p-5 sm:p-6">
            <h2 class="font-semibold text-white">{{ __('What happened') }}</h2>
            <ol class="mt-3 space-y-2 text-sm">
                @foreach ($history as $row)
                    <li class="flex flex-wrap gap-x-3 text-mist-100"><span class="text-mist-300">{{ $row->created_at->format('d M Y, H:i') }}</span><span class="font-semibold text-white">{{ $row->user->name }}</span><span class="min-w-0 break-words">{{ $row->description }}</span></li>
                @endforeach
            </ol>
            <p class="mt-5 flex flex-wrap gap-x-6 gap-y-2 text-sm font-semibold">
                @if ($before) <a href="{{ route('admin.reports.placement', $before) }}" class="text-gold-300 hover:underline">&larr; {{ __('Came from :ref', ['ref' => $before->reference()]) }}</a> @endif
                @if ($after) <a href="{{ route('admin.reports.placement', $after) }}" class="text-gold-300 hover:underline">{{ __('Went on as :ref', ['ref' => $after->reference()]) }} &rarr;</a> @endif
            </p>
        </section>
    </div>
</x-circle-reports>
