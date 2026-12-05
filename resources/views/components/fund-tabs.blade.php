@props(['tab'])

{{-- Full ledger, Club Fund and Company Account belong together. --}}
<x-tab-card {{ $attributes }} :items="[
    [__('Full ledger'), route('admin.funds.index'), $tab === 'ledger'],
    [__('Club Fund'), route('admin.funds.club'), $tab === 'club'],
    [__('Company Account'), route('admin.company'), $tab === 'company'],
]" />
