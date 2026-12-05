{{-- Filter form and placement table. Expects $placements, $filters; $searchable for the admin (member search and detail links). --}}
@php($input = 'rounded-lg border-white/20 text-sm')
<form method="GET" class="flex flex-wrap items-end gap-3 p-4 sm:px-6">
    <label>
        <span class="mb-1 block text-sm text-mist-200">{{ __('Kind') }}</span>
        <select name="kind" class="{{ $input }}">
            <option value="">{{ __('All kinds') }}</option>
            @foreach (\App\Enums\PlacementSource::cases() as $kind)
                <option value="{{ $kind->value }}" @selected(($filters['kind'] ?? '') === $kind->value)>{{ $kind->label() }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span class="mb-1 block text-sm text-mist-200">{{ __('Status') }}</span>
        <select name="status" class="{{ $input }}">
            <option value="">{{ __('All') }}</option>
            @foreach (\App\Enums\PlacementStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span class="mb-1 block text-sm text-mist-200">{{ __('Circle') }}</span>
        <select name="circle" class="{{ $input }}">
            <option value="">{{ __('All circles') }}</option>
            @foreach (range(1, 15) as $level)
                <option value="{{ $level }}" @selected((int) ($filters['circle'] ?? 0) === $level)>{{ __('Circle :n', ['n' => $level]) }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span class="mb-1 block text-sm text-mist-200">{{ __('From recycle') }}</span>
        <input type="number" name="recycle" min="0" max="65535" value="{{ $filters['recycle'] ?? '' }}" placeholder="{{ __('All') }}" title="{{ __('0 = first board') }}" class="{{ $input }} w-24">
    </label>
    @if ($searchable ?? false)
        <label><span class="mb-1 block text-sm text-mist-200">{{ __('Member') }}</span><input type="search" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('ID, name, email or code') }}" class="{{ $input }} w-48"></label>
    @endif
    <label><span class="mb-1 block text-sm text-mist-200">{{ __('From') }}</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="{{ $input }}"></label>
    <label><span class="mb-1 block text-sm text-mist-200">{{ __('To') }}</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="{{ $input }}"></label>
    <button type="submit" class="rounded-lg bg-gold-400 px-4 py-2 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Filter') }}</button>
    @if (array_filter($filters, fn ($value) => $value !== null)) <a href="{{ url()->current() }}" class="px-2 py-2 text-sm font-medium text-gold-300 hover:underline">{{ __('Clear') }}</a> @endif
    @if ($errors->any()) <p role="alert" class="w-full text-sm text-rose-300">{{ $errors->first() }}</p> @endif
</form>

@if ($placements->isEmpty())
    <p class="border-t border-white/10 px-6 py-10 text-center text-sm text-mist-200">{{ __('No placements found.') }}</p>
@else
    <x-scroll-hint />
    <div class="magic-scroll overflow-x-auto border-t border-white/10">
        <table class="w-full min-w-[1020px] text-left text-sm">
            <thead class="bg-white/5 text-mist-200">
                <tr>
                    @foreach ([__('Event'), __('ID of'), __('From board'), __('Position filled by'), __('Sent to'), __('New seat'), __('What the demo amount became')] as $heading)
                        <th scope="col" class="px-4 py-2.5 font-medium first:pl-6 last:pr-6">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-white/10">
                @foreach ($placements as $event)
                    @php($seat = $event->destinationPosition)
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-4 py-3 pl-6">
                            @if ($searchable ?? false)
                                <a href="{{ route('admin.reports.placement', $event) }}" class="font-mono font-semibold text-gold-300 hover:underline">{{ $event->reference() }}</a>
                            @else
                                <span class="font-mono font-semibold text-white">{{ $event->reference() }}</span>
                            @endif
                            <span class="block text-xs text-mist-300">{{ $event->created_at->format('d M Y, H:i') }}</span>
                        </td>
                        <td class="px-4 py-3 font-semibold text-white">{{ $event->owner->name }}<span class="block text-xs font-normal text-mist-300">#{{ $event->owner_id }}</span></td>
                        <td class="whitespace-nowrap px-4 py-3 text-mist-100">{{ $event->circle->name }} · {{ $event->sourceBoard->boardLabel() }}<span class="block text-xs text-mist-300">{{ $event->sourcePosition ? __('Position :n', ['n' => $event->sourcePosition->position_no]) : $event->kind->label() }}</span></td>
                        <td class="px-4 py-3 text-mist-100">@if ($event->incomingUser) {{ $event->incomingUser->name }}<span class="block text-xs text-mist-300">#{{ $event->incoming_user_id }}</span> @else — @endif</td>
                        <td class="px-4 py-3 text-mist-100">{{ $event->targetLabel() }}<span class="block text-xs text-mist-300">@if ($event->destinationOwner) {{ $event->destinationOwner->name }} #{{ $event->destination_owner_id }} @else {{ __('Nobody') }} @endif</span></td>
                        <td class="px-4 py-3 text-mist-100">
                            <x-fund-badge :tone="$event->status->tone()">{{ $event->status->label() }}</x-fund-badge>
                            <span class="mt-1 block text-xs text-mist-200">{{ $seat ? $seat->membership->boardLabel().' · '.__('Position :n', ['n' => $seat->position_no]) : $event->reason }}</span>
                        </td>
                        <td class="px-4 py-3 pr-6 text-mist-100">
                            @if ($seat)
                                {{ $seat->outcome }}
                                @if ($entry = $event->ledgerEntries->first()) <span class="block text-xs text-mist-300">{{ number_format((float) $entry->amount) }} USDT {{ __('demo') }} &rarr; {{ $entry->toAccount->label() }}</span> @endif
                            @else
                                {{ number_format((float) $event->amount) }} USDT {{ __('demo') }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($placements->hasPages()) <div class="border-t border-white/10 px-6 py-3">{{ $placements->links() }}</div> @endif
@endif
