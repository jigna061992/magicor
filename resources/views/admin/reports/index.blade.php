<x-circle-reports tab="overview" :title="__('Circle Reports')" :subtitle="__('Boards, recycles and placements of all members. Demo amounts only.')">
    <dl class="grid grid-cols-2 gap-x-8 gap-y-6 p-5 sm:p-6 lg:grid-cols-4">
        @foreach ([
            [__('Members'), number_format($totals['users']), __('Root and normal users'), route('admin.users.index')],
            [__('Circles started'), number_format($totals['circles']), __(':n first boards are complete', ['n' => number_format($totals['first_completed'])]), route('admin.circles.index')],
            [__('Recycles running'), number_format($totals['recycles_active']), __('Recycle 1 and higher'), null],
            [__('Recycles completed'), number_format($totals['recycles_completed']), __('Kept as history'), null],
            [__('Placements'), number_format($totals['placements']), __('IDs sent to other boards'), route('admin.reports.placements')],
            [__('Sponsor placements'), number_format($totals['sponsor_placements']), __('Position 2, even recycles'), route('admin.reports.placements', ['kind' => 'sponsor_level'])],
            [__('Downline placements'), number_format($totals['downline_placements']), __('Position 2, odd recycles'), route('admin.reports.placements', ['kind' => 'downline_level'])],
            [__('Waiting placements'), number_format($totals['waiting']), __('Their person or board is not there yet'), route('admin.reports.placements', ['status' => 'waiting'])],
            [__('Circle upgrades'), number_format($totals['upgrades']), __('Started automatically'), route('admin.reports.upgrades')],
            [__('Club Fund'), number_format($totals['club_fund'], 2), __('USDT demo'), route('admin.funds.club')],
            [__('Personal circle income'), number_format($totals['circle_income'], 2), __('USDT demo, all members'), null],
        ] as [$label, $value, $hint, $url])
            <div>
                <dt class="text-sm text-mist-200">{{ $label }}</dt>
                <dd class="mt-0.5 text-2xl font-semibold tabular-nums text-white">@if ($url) <a href="{{ $url }}" class="hover:text-gold-300 hover:underline">{{ $value }}</a> @else {{ $value }} @endif</dd>
                <dd class="mt-0.5 text-xs text-mist-300">{{ $hint }}</dd>
            </div>
        @endforeach
    </dl>
</x-circle-reports>
