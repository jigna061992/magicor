@props(['member'])

<x-fund-badge :tone="$member->isActivated() ? 'income' : 'hold'">{{ $member->activation_status->label() }}</x-fund-badge>
