{{-- Runs of Royalty or Salary. Expects $texts from GoalIncomeController, $runs, $totals, $date. --}}
<x-app-layout>
    <x-slot name="title">{{ $texts['title'] }}</x-slot>

    <x-slot name="header">
        <h1 class="text-xl font-semibold text-white">{{ $texts['title'] }}</h1>
        <p class="mt-1 text-sm text-mist-200">{{ $texts['intro'] }}</p>
    </x-slot>

    <x-demo-credits-notice class="mb-4" />

    <div class="magic-panel">
        <x-spin-border />
        <dl class="grid gap-4 border-b border-white/10 p-5 sm:p-6 md:grid-cols-2">
            @foreach ($totals as $no => $goal)
                <div class="rounded-xl border border-white/20 bg-night-950/40 p-4 text-sm">
                    <dt class="font-semibold text-white">{{ $texts['labels'][$no] ?? $texts['name'].' '.$no }} <span class="font-normal text-mist-200">{{ $texts['goals'][$no] }} · {{ $goal['percent'] }}%</span></dt>
                    @foreach ([[__('Paid'), number_format((float) $goal['paid'], 2)], [__('Members who reached it'), $goal['reached']], [__('At the maximum of :cap', ['cap' => number_format($goal['cap'])]), $goal['capped']]] as [$term, $value])
                        <dd class="mt-1.5 flex justify-between gap-3 text-mist-100"><span>{{ $term }}</span><span class="tabular-nums">{{ $value }}</span></dd>
                    @endforeach
                </div>
            @endforeach
        </dl>

        <form method="POST" action="{{ route($texts['route'].'.store') }}" class="flex flex-wrap items-end gap-3 border-b border-white/10 p-4 sm:px-6" data-submit-once>
            @csrf
            <label>
                <span class="mb-1 block text-sm text-mist-200">{{ $texts['any_day'] }}</span>
                <input type="date" name="date" value="{{ old('date', $date) }}" max="{{ $date }}" required class="text-sm">
            </label>
            <button type="submit" onclick="return confirm(@js(__('Distribute all new Club Fund money up to the end of this period now? Payouts cannot be undone. Demo credits only.')))" class="min-h-[2.5rem] rounded-lg bg-gold-400 px-4 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Run now') }}</button>
            <p class="basis-full text-xs text-mist-200">{{ $texts['help'] }}</p>
            @error('date') <p role="alert" class="basis-full text-sm text-rose-200">{{ $message }}</p> @enderror
        </form>

        @if ($runs->isEmpty())
            <p class="px-6 py-10 text-center text-sm text-mist-200">{{ $texts['empty'] }}</p>
        @else
            <x-scroll-hint />
            <div class="magic-scroll overflow-x-auto">
                <table class="w-full min-w-[860px] text-left text-sm">
                    <thead class="bg-white/5 text-mist-200">
                        <tr>
                            <th scope="col" class="px-3 py-2.5 pl-6 font-medium">{{ $texts['period'] }}</th>
                            @foreach ([__('New Club Fund'), __('To share'), $texts['name'].' 1', $texts['name'].' 2', __('Paid'), __('Next run')] as $heading)
                                <th scope="col" class="px-3 py-2.5 text-right font-medium">{{ $heading }}</th>
                            @endforeach
                            <th scope="col" class="px-3 py-2.5 pr-6 font-medium">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10 tabular-nums">
                        @foreach ($runs as $run)
                            <tr class="align-top text-mist-100">
                                <td class="whitespace-nowrap px-3 py-3 pl-6"><a href="{{ route($texts['route'].'.show', $run) }}" class="font-semibold text-gold-300 hover:underline">{{ $run->dateLabel() }}</a></td>
                                <td class="px-3 py-3 text-right">{{ number_format((float) $run->inflow_amount, 2) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format((float) $run->distributable_amount, 2) }}</td>
                                @foreach ([1, 2] as $no)
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{{ number_format((float) $run->{"pool{$no}"}, 2) }}<span class="block text-xs text-mist-300">{{ trans_choice(':count member|:count members', $run->{"eligible{$no}"}) }}</span></td>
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
    </div>
</x-app-layout>
