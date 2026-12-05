@props(['balance'])

{{-- The member's demo balance. The two buttons wait for actions that do not exist yet: a tap only says so. --}}
<x-hero-card {{ $attributes }} :title="__('My Wallet')" :subtitle="__('Mock USDT')" :badge="__('BEP20 Testnet')" :amount="$balance"
             :note="__('Kept in this app only. Nothing is on the blockchain yet.')">
    @foreach ([
        ['arrow-down', __('Deposit'), 'border-gold-100/80 from-gold-300 to-gold-500 !text-brand-950', null],
        ['arrow-up', __('Withdraw'), 'border-brand-300/70 from-brand-500 to-brand-700', auth()->user()->isSuperAdmin() ? null : route('withdrawals.index')],
    ] as [$icon, $label, $colors, $href])
        @if ($href)
            <a href="{{ $href }}" class="flex min-h-[3.25rem] flex-col items-center justify-center rounded-2xl border bg-gradient-to-b px-1 py-1.5 text-[13px] font-bold text-white sm:text-base {{ $colors }}">
                <span class="flex items-center gap-1.5 whitespace-nowrap"><x-icon :name="$icon" class="h-4 w-4 sm:h-5 sm:w-5" /> {{ $label }}</span>
            </a>
            @continue
        @endif
        <button type="button" aria-disabled="true" @click="$dispatch('toast', @js(__('Not available yet in this demo')))"
                class="flex min-h-[3.25rem] flex-col items-center justify-center rounded-2xl border bg-gradient-to-b px-1 py-1.5 text-[13px] font-bold text-white sm:text-base {{ $colors }}">
            <span class="flex items-center gap-1.5 whitespace-nowrap"><x-icon :name="$icon" class="h-4 w-4 sm:h-5 sm:w-5" /> {{ $label }}</span>
            {{-- <span class="text-[11px] font-medium">{{ __('Demo · coming later') }}</span> --}}
        </button>
    @endforeach
</x-hero-card>
