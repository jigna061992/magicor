@props(['summary'])

{{-- Where every demo credit of the platform is now, one card for each amount. Expects FundFlowService::platformSummary(). --}}
<div {{ $attributes->merge(['class' => 'grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-6']) }}>
    @foreach ([
        ['club_fund', 'coins', __('Club Fund'), __('Collected, less what was shared out')],
        ['member_income', 'wallet', __('Demo wallets'), __('Member income and unused demo credits')],
        ['held', 'lock', __('Held for upgrade'), __('Pays for the next circle')],
        ['activation_fund', 'user-plus', __('Activation Fund'), __('Only collected')],
        ['company', 'home', __('Company Account'), __('No sponsor at that level, and its Club Fund share')],
        ['pending', 'clock', __('Pending'), __('Waiting IDs and open rules')],
        ['held_income', 'lock', __('Circle income on hold'), __('Until the member has an activated direct')],
        ['withdrawn', 'wallet', __('Withdrawn (demo)'), __('85% of members\' withdrawals; nothing was sent')],
        ['activation_wallets', 'bolt', __('Members\' Activation Funds'), __('10% of incomes and the Circle 15 share')],
    ] as [$key, $icon, $label, $hint])
        <x-stat-card compact colorful :icon="$icon" :label="$label" :value="number_format($summary[$key], 2)" :hint="$hint" />
    @endforeach
    <x-stat-card compact colorful class="col-span-2" :icon="$summary['balanced'] ? 'check' : 'alert'" :tone="$summary['balanced'] ? 'green' : 'red'" :label="__('Total issued')" :value="number_format($summary['joined'], 2)"
                 :hint="$summary['balanced'] ? __('Equals the sum of the others') : __('Does NOT match the others')" />
</div>
