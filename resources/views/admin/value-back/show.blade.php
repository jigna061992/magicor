<x-app-layout>
    <x-slot name="title">{{ __('Value Back Bonus') }}</x-slot>

    <x-slot name="header">
        <a href="{{ route('admin.value-back.index') }}" class="text-sm font-medium text-gold-300 hover:underline">&larr; {{ __('All runs') }}</a>
        <h1 class="text-xl font-semibold text-white">{{ __('Value Back Bonus of :date', ['date' => $run->dateLabel()]) }}</h1>
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <div class="magic-panel">
        <x-spin-border />
        <dl class="grid grid-cols-2 gap-x-8 gap-y-5 p-5 sm:p-6 lg:grid-cols-4">
            @foreach ([
                [__('New Club Fund money'), number_format((float) $run->inflow_amount, 2)],
                [__('From the run before'), number_format((float) $run->carried, 2)],
                [__('To share'), number_format((float) $run->pool, 2)],
                [__('Members'), $run->eligible],
                [__('Paid'), number_format((float) $run->paid_total, 2)],
                [__('Goes to the next run'), number_format((float) $run->unpaid_total, 2)],
            ] as [$term, $value])
                <div><dt class="text-sm text-mist-200">{{ $term }}</dt><dd class="mt-0.5 text-2xl font-semibold tabular-nums text-white">{{ $value }}</dd></div>
            @endforeach
            <div><dt class="text-sm text-mist-200">{{ __('Status') }}</dt><dd class="mt-1.5"><x-fund-badge :tone="$run->status->tone()">{{ $run->status->label() }}</x-fund-badge></dd></div>
            @if ($run->error_message) <div class="col-span-full break-words text-sm text-rose-200">{{ $run->error_message }}</div> @endif
        </dl>
        <x-run-limit :run="$run" class="mx-5 mb-5 sm:mx-6" />

        <form method="GET" class="flex flex-wrap items-end gap-3 border-t border-white/10 p-4 sm:px-6">
            <label><span class="mb-1 block text-sm text-mist-200">{{ __('Member') }}</span><input type="search" name="search" maxlength="100" value="{{ $search }}" placeholder="{{ __('ID, name, email or code') }}" class="w-56 text-sm"></label>
            <button type="submit" class="rounded-lg bg-gold-400 px-4 py-2 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Search') }}</button>
        </form>

        @if ($payouts->isEmpty())
            <p class="border-t border-white/10 px-6 py-10 text-center text-sm text-mist-200">{{ __('No payouts found.') }}</p>
        @else
            <x-scroll-hint />
            <div class="magic-scroll overflow-x-auto border-t border-white/10">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead class="bg-white/5 text-mist-200">
                        <tr>
                            <th scope="col" class="px-3 py-2.5 pl-6 font-medium">{{ __('Member') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-medium">{{ __('Equal share') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-medium">{{ __('Paid') }}</th>
                            <th scope="col" class="px-3 py-2.5 pr-6 text-right font-medium">{{ __('Left until maximum') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10 tabular-nums">
                        @foreach ($payouts as $payout)
                            <tr class="text-mist-100">
                                <td class="px-3 py-3 pl-6"><a href="{{ route('admin.users.dashboard', $payout->user) }}" class="font-semibold text-gold-300 hover:underline">{{ $payout->user->name }}</a> <span class="text-mist-300">#{{ $payout->user_id }}</span></td>
                                <td class="px-3 py-3 text-right">{{ number_format((float) $payout->share_amount, 2) }}</td>
                                <td class="px-3 py-3 text-right font-semibold text-emerald-300">{{ number_format((float) $payout->paid_amount, 2) }}</td>
                                <td class="px-3 py-3 pr-6 text-right">{{ number_format((float) $payout->cap_remaining_after, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($payouts->hasPages()) <div class="border-t border-white/10 px-6 py-3">{{ $payouts->links() }}</div> @endif
        @endif
    </div>
</x-app-layout>
