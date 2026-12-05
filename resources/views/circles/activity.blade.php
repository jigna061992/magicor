<x-app-layout>
    <x-slot name="title">{{ __('Circle activity') }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-white">{{ __('Circle activity') }}</h1>
                <p class="mt-1 text-sm text-mist-300">{{ $admin ? __('Every circle event of every member.') : __('Everything that happened on your circle boards.') }}</p>
            </div>
            <x-simulation-badge />
        </div>
    </x-slot>

    <div class="magic-panel">
        <x-spin-border />
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-white/10 p-4 sm:px-6">
            @if ($admin)
                <label class="min-w-0 flex-1 sm:max-w-xs">
                    <span class="mb-1 block text-sm text-mist-200">{{ __('Member name or code') }}</span>
                    <input type="search" name="search" value="{{ $filters['search'] }}" maxlength="100" class="w-full rounded-lg border-white/20 text-sm focus:border-brand-500 focus:ring-brand-500">
                </label>
            @endif
            <label>
                <span class="mb-1 block text-sm text-mist-200">{{ __('Event') }}</span>
                <select name="type" class="rounded-lg border-white/20 text-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">{{ __('All events') }}</option>
                    @foreach (\App\Enums\CircleEventType::cases() as $type)
                        <option value="{{ $type->value }}" @selected($filters['type'] === $type)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="rounded-lg bg-gold-400 px-4 py-2 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Filter') }}</button>
        </form>

        @if ($events->isEmpty())
            <p class="px-6 py-10 text-center text-sm text-mist-300">{{ __('No circle activity found.') }}</p>
        @else
            <x-scroll-hint />
            <div class="magic-scroll overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="bg-white/5 text-mist-300">
                        <tr>
                            <th scope="col" class="px-6 py-2.5 font-medium">{{ __('Date') }}</th>
                            @if ($admin) <th scope="col" class="px-4 py-2.5 font-medium">{{ __('Member') }}</th> @endif
                            <th scope="col" class="px-4 py-2.5 font-medium">{{ __('Event') }}</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">{{ __('Details') }}</th>
                            <th scope="col" class="px-6 py-2.5 text-right font-medium">{{ __('Demo amount') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        @foreach ($events as $event)
                            <tr class="align-top">
                                <td class="whitespace-nowrap px-6 py-3 text-mist-200">{{ $event->created_at->format('d M Y, H:i') }}</td>
                                @if ($admin) <td class="px-4 py-3 font-medium text-white">{{ $event->user->name }}</td> @endif
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-white">{{ $event->type->label() }}</td>
                                <td class="px-4 py-3 text-mist-100">{{ $event->description }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-right tabular-nums text-white">{{ $event->amount !== null ? number_format((float) $event->amount).' USDT' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($events->hasPages()) <div class="border-t border-white/10 px-6 py-3">{{ $events->links() }}</div> @endif
        @endif
    </div>
</x-app-layout>
