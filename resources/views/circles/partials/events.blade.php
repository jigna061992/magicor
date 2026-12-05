{{-- Circle activity history. Expects: $events (Collection<CircleEvent>). --}}
<div class="magic-panel">
    <x-spin-border />
    <div class="flex items-center justify-between border-b border-white/10 px-5 py-4">
        <h2 class="font-semibold text-white">{{ __('Circle activity') }}</h2>
        <x-simulation-badge />
    </div>

    @if ($events->isEmpty())
        <p class="px-5 py-8 text-center text-sm text-mist-300">{{ __('No circle activity yet.') }}</p>
    @else
        <ul class="divide-y divide-white/10">
            @foreach ($events as $event)
                <li wire:key="event-{{ $event->id }}" class="flex flex-wrap items-start justify-between gap-2 px-5 py-3 text-sm">
                    <div class="min-w-0 flex-1">
                        <span @class([
                            'mr-2 inline-flex rounded px-1.5 py-0.5 text-[11px] font-semibold',
                            'bg-amber-400/15 text-amber-300' => in_array($event->type->value, ['rule_pending', 'placement_pending']),
                            'bg-white/15 text-gold-300' => ! in_array($event->type->value, ['rule_pending', 'placement_pending']),
                        ])>{{ $event->type->label() }}</span>
                        <span class="text-mist-100">{{ $event->description }}</span>
                    </div>
                    <div class="shrink-0 text-right text-xs text-mist-300">
                        @if ($event->amount !== null)
                            <span class="font-semibold text-mist-100">{{ number_format((float) $event->amount) }} USDT</span> ·
                        @endif
                        {{ $event->created_at->diffForHumans() }}
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
