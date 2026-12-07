{{-- One run of Royalty or Salary. Expects $texts from GoalIncomeController, $run, $payouts, $search. --}}
<x-app-layout>
    <x-slot name="title">{{ $texts['title'] }}</x-slot>

    <x-slot name="header">
        <a href="{{ route($texts['route'].'.index') }}" class="text-sm font-medium text-gold-300 hover:underline">&larr; {{ __('All runs') }}</a>
        <h1 class="text-xl font-semibold text-white">{{ $texts['name'] }} · {{ $run->dateLabel() }}</h1>
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <div class="magic-panel">
        <x-spin-border />
        <section class="p-5 sm:p-6">
            <dl class="grid grid-cols-2 gap-x-8 gap-y-5 lg:grid-cols-5">
                @foreach ([[__('New Club Fund money'), $run->inflow_amount], [__('To share'), $run->distributable_amount], [__('Paid'), $run->paid_total], [__('Goes to the next run'), $run->unpaid_total]] as [$term, $value])
                    <div><dt class="text-sm text-mist-200">{{ $term }}</dt><dd class="mt-0.5 text-2xl font-semibold tabular-nums text-white">{{ number_format((float) $value, 2) }}</dd></div>
                @endforeach
                <div><dt class="text-sm text-mist-200">{{ __('Status') }}</dt><dd class="mt-1.5"><x-fund-badge :tone="$run->status->tone()">{{ $run->status->label() }}</x-fund-badge></dd></div>
            </dl>
            <x-run-limit :run="$run" class="mt-4" />
            @if ($run->error_message) <p class="mt-4 break-words text-sm text-rose-200">{{ $run->error_message }}</p> @endif

            <dl class="mt-6 grid gap-4 md:grid-cols-2">
                @foreach ($texts['goals'] as $no => $goal)
                    <div class="rounded-xl border border-white/20 bg-night-950/40 p-4 text-sm">
                        <dt class="font-semibold text-white">{{ $texts['labels'][$no] ?? $texts['name'].' '.$no }} <span class="font-normal text-mist-200">{{ $goal }}</span></dt>
                        @foreach ([[__('Pool'), $run->{"pool{$no}"}], [__('of it from the run before'), $run->{"carried{$no}"}], [__('Paid'), $run->{"paid{$no}"}], [__('Goes to the next run'), $run->unpaid($no)]] as [$term, $value])
                            <dd class="mt-1.5 flex justify-between gap-3 text-mist-100"><span>{{ $term }}</span><span class="tabular-nums">{{ number_format((float) $value, 2) }}</span></dd>
                        @endforeach
                        <dd class="mt-1.5 flex justify-between gap-3 text-mist-100"><span>{{ __('Members') }}</span><span class="tabular-nums">{{ $run->{"eligible{$no}"} }}</span></dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <form method="GET" class="flex flex-wrap items-end gap-3 border-t border-white/10 p-4 sm:px-6">
            <label><span class="mb-1 block text-sm text-mist-200">{{ __('Member') }}</span><input type="search" name="search" maxlength="100" value="{{ $search }}" placeholder="{{ __('ID, name, email or code') }}" class="w-56 text-sm"></label>
            <button type="submit" class="rounded-lg bg-gold-400 px-4 py-2 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Search') }}</button>
        </form>

        @if ($payouts->isEmpty())
            <p class="border-t border-white/10 px-6 py-10 text-center text-sm text-mist-200">{{ __('No payouts found.') }}</p>
        @else
            <x-scroll-hint />
            <div class="magic-scroll overflow-x-auto border-t border-white/10">
                <table class="w-full min-w-[620px] text-left text-sm">
                    <thead class="bg-white/5 text-mist-200">
                        <tr>
                            <th scope="col" class="px-3 py-2.5 pl-6 font-medium">{{ __('Member') }}</th>
                            <th scope="col" class="px-3 py-2.5 font-medium">{{ $texts['name'] }}</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-medium">{{ __('Equal share') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-medium">{{ __('Paid') }}</th>
                            <th scope="col" class="px-3 py-2.5 pr-6 text-right font-medium">{{ __('Left until maximum') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10 tabular-nums">
                        @foreach ($payouts as $payout)
                            <tr class="text-mist-100">
                                <td class="px-3 py-3 pl-6"><a href="{{ route('admin.users.dashboard', $payout->user) }}" class="font-semibold text-gold-300 hover:underline">{{ $payout->user->name }}</a> <span class="text-mist-300">#{{ $payout->user_id }}</span></td>
                                <td class="px-3 py-3">{{ $texts['labels'][$payout->{$texts['number']}] ?? $payout->{$texts['number']} }}</td>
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
