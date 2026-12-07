<x-referral-incentive tab="runs" :title="__('Direct Referral Incentive')" :subtitle="__('Every night at 00:05 India time the day before is distributed. One row per day.')">
    <section class="border-b border-white/10 p-4 sm:px-6">
        @unless ($enabled)
            <p role="status" class="mb-3 rounded-lg border border-rose-300/50 bg-night-950/55 px-4 py-2.5 text-sm font-semibold text-rose-200">{{ __('The incentive is switched off in the settings. New Club Fund money is kept for the next run.') }}</p>
        @endunless
        <form method="POST" action="{{ route('admin.referral-incentive.store') }}" class="flex flex-wrap items-end gap-3" data-submit-once>
            @csrf
            <label>
                <span class="mb-1 block text-sm text-mist-200">{{ __('Day to distribute') }}</span>
                <input type="date" name="date" value="{{ old('date', $date) }}" max="{{ $date }}" required class="text-sm">
            </label>
            <button type="submit" onclick="return confirm(@js(__('Distribute all new Club Fund money up to this day now? Payouts cannot be undone. Demo credits only.')))" class="min-h-[2.5rem] rounded-lg bg-gold-400 px-4 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Run now') }}</button>
            <p class="basis-full text-xs text-mist-200">{{ __('A run counts all Club Fund money that no earlier run has counted, so a missed night is made up. A day can be distributed only once.') }}</p>
            @error('date') <p role="alert" class="basis-full text-sm text-rose-200">{{ $message }}</p> @enderror
        </form>
    </section>

    @if ($runs->isEmpty())
        <p class="px-6 py-10 text-center text-sm text-mist-200">{{ __('No day has been distributed yet.') }}</p>
    @else
        <x-scroll-hint />
        <div class="magic-scroll overflow-x-auto">
            <table class="w-full min-w-[960px] text-left text-sm">
                <thead class="bg-white/5 text-mist-200">
                    <tr>
                        <th scope="col" class="px-3 py-2.5 pl-6 font-medium">{{ __('Day') }}</th>
                        @foreach ([__('New Club Fund'), __('To share'), \App\Models\DirectReferralIncentiveSetting::rank(1), \App\Models\DirectReferralIncentiveSetting::rank(2), \App\Models\DirectReferralIncentiveSetting::rank(3), __('Paid'), __('Not paid')] as $heading)
                            <th scope="col" class="px-3 py-2.5 text-right font-medium">{{ $heading }}</th>
                        @endforeach
                        <th scope="col" class="px-3 py-2.5 pr-6 font-medium">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10 tabular-nums">
                    @foreach ($runs as $run)
                        <tr class="align-top text-mist-100">
                            <td class="whitespace-nowrap px-3 py-3 pl-6"><a href="{{ route('admin.referral-incentive.show', $run) }}" class="font-semibold text-gold-300 hover:underline">{{ $run->dateLabel() }}</a></td>
                            <td class="px-3 py-3 text-right">{{ number_format((float) $run->inflow_amount, 2) }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format((float) $run->distributable_amount, 2) }}</td>
                            @foreach ([1, 2, 3] as $tier)
                                <td class="whitespace-nowrap px-3 py-3 text-right">{{ number_format((float) $run->{"pool{$tier}"}, 2) }}<span class="block text-xs text-mist-300">{{ trans_choice(':count member|:count members', $run->{"eligible{$tier}"}) }}</span></td>
                            @endforeach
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
</x-referral-incentive>
