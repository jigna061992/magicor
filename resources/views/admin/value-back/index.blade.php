<x-app-layout>
    <x-slot name="title">{{ __('Value Back Bonus') }}</x-slot>

    <x-slot name="header">
        <h1 class="text-xl font-semibold text-white">{{ __('Value Back Bonus') }}</h1>
        <p class="mt-1 text-sm text-mist-200">{{ __(':percent% of new Club Fund money, shared equally among all members :days days after their activation, up to :cap each.', ['percent' => config('magicor.club_fund_shares')['Value Back Bonus'], 'days' => config('magicor.value_back.wait_days'), 'cap' => config('magicor.value_back.max_per_member')]) }}</p>
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <div class="magic-panel">
        <x-spin-border />
        <dl class="grid grid-cols-2 gap-x-8 gap-y-5 border-b border-white/10 p-5 sm:p-6 lg:grid-cols-3">
            @foreach ([
                [__('Total paid'), number_format((float) $totals['paid'], 2)],
                [__('Members who received it'), $totals['members']],
                [__('Members at the maximum'), $totals['capped']],
            ] as [$term, $value])
                <div><dt class="text-sm text-mist-200">{{ $term }}</dt><dd class="mt-0.5 text-2xl font-semibold tabular-nums text-white">{{ $value }}</dd></div>
            @endforeach
        </dl>

        <form method="POST" action="{{ route('admin.value-back.store') }}" class="flex flex-wrap items-end gap-3 border-b border-white/10 p-4 sm:px-6" data-submit-once>
            @csrf
            <label>
                <span class="mb-1 block text-sm text-mist-200">{{ __('Day to distribute') }}</span>
                <input type="date" name="date" value="{{ old('date', $date) }}" max="{{ $date }}" required class="text-sm">
            </label>
            <button type="submit" onclick="return confirm(@js(__('Distribute all new Club Fund money up to this day now? Payouts cannot be undone. Demo credits only.')))" class="min-h-[2.5rem] rounded-lg bg-gold-400 px-4 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Run now') }}</button>
            <p class="basis-full text-xs text-mist-200">{{ __('Runs by itself every night at 00:10 India time. What is not paid goes to the next run. A day can be distributed only once.') }}</p>
            @error('date') <p role="alert" class="basis-full text-sm text-rose-200">{{ $message }}</p> @enderror
        </form>

        @if ($runs->isEmpty())
            <p class="px-6 py-10 text-center text-sm text-mist-200">{{ __('No day has been distributed yet.') }}</p>
        @else
            <x-scroll-hint />
            <div class="magic-scroll overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-white/5 text-mist-200">
                        <tr>
                            <th scope="col" class="px-3 py-2.5 pl-6 font-medium">{{ __('Day') }}</th>
                            @foreach ([__('New Club Fund'), __('From the run before'), __('To share'), __('Members'), __('Paid'), __('Next run')] as $heading)
                                <th scope="col" class="px-3 py-2.5 text-right font-medium">{{ $heading }}</th>
                            @endforeach
                            <th scope="col" class="px-3 py-2.5 pr-6 font-medium">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10 tabular-nums">
                        @foreach ($runs as $run)
                            <tr class="align-top text-mist-100">
                                <td class="whitespace-nowrap px-3 py-3 pl-6"><a href="{{ route('admin.value-back.show', $run) }}" class="font-semibold text-gold-300 hover:underline">{{ $run->dateLabel() }}</a></td>
                                <td class="px-3 py-3 text-right">{{ number_format((float) $run->inflow_amount, 2) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format((float) $run->carried, 2) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format((float) $run->pool, 2) }}</td>
                                <td class="px-3 py-3 text-right">{{ $run->eligible }}</td>
                                <td class="px-3 py-3 text-right font-semibold text-emerald-300">{{ number_format((float) $run->paid_total, 2) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format((float) $run->unpaid_total, 2) }}</td>
                                <td class="max-w-[14rem] px-3 py-3 pr-6"><x-fund-badge :tone="$run->status->tone()">{{ $run->status->label() }}</x-fund-badge>@if ($run->error_message) <span class="mt-1 block break-words text-xs text-rose-200">{{ Str::limit($run->error_message, 120) }}</span> @endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($runs->hasPages()) <div class="border-t border-white/10 px-6 py-3">{{ $runs->links() }}</div> @endif
        @endif
    </div>
</x-app-layout>
