<x-referral-incentive tab="report" :title="__('Incentive report')" :subtitle="__('All runs together, in demo USDT.')">
    <section class="p-5 sm:p-6">
        <p class="text-sm text-mist-200">{{ __('Total paid') }}</p>
        <p class="text-3xl font-bold tabular-nums text-white">{{ number_format((float) $report['paid'], 2) }}</p>
        <dl class="mt-6 grid gap-4 md:grid-cols-3">
            @foreach ($report['tiers'] as $no => $tier)
                <div class="rounded-xl border border-white/20 bg-night-950/40 p-4 text-sm">
                    <dt class="font-semibold text-white">{{ __('Incentive :n', ['n' => $no]) }} <span class="font-normal text-mist-200">{{ trans_choice(':count direct|:count directs', $tier['required']) }}</span></dt>
                    @foreach ([[__('Paid'), number_format((float) $tier['paid'], 2)], [__('Members who reached it'), $tier['qualified']], [__('At the maximum of :cap', ['cap' => number_format((float) $tier['cap'])]), $tier['capped']]] as [$term, $value])
                        <dd class="mt-1.5 flex justify-between gap-3 text-mist-100"><span>{{ $term }}</span><span class="tabular-nums">{{ $value }}</span></dd>
                    @endforeach
                </div>
            @endforeach
        </dl>
    </section>

    <section class="border-t border-white/10 p-5 sm:p-6">
        <h2 class="font-semibold text-white">{{ __('Members who received the full :cap', ['cap' => number_format((float) $report['cap'])]) }} <span class="text-mist-300">({{ $report['capped']->total() }})</span></h2>
        @forelse ($report['capped'] as $row)
            <p class="mt-3 flex justify-between gap-3 text-sm"><a href="{{ route('admin.users.dashboard', $row->user) }}" class="font-semibold text-gold-300 hover:underline">{{ $row->user->name }} #{{ $row->user_id }}</a><span class="tabular-nums text-mist-100">{{ number_format((float) $row->received, 2) }}</span></p>
        @empty
            <p class="mt-2 text-sm text-mist-200">{{ __('Nobody yet.') }}</p>
        @endforelse
        @if ($report['capped']->hasPages()) <div class="mt-4">{{ $report['capped']->links() }}</div> @endif
    </section>
</x-referral-incentive>
