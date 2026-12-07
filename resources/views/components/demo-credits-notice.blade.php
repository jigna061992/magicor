{{-- Admin pages only: members see the simulation note in the footer and "USDT demo" next to every amount (client 2026-12-05) --}}
@if (auth()->user()?->isSuperAdmin())
<p {{ $attributes->merge(['class' => 'rounded-lg border border-amber-400/40 bg-amber-400/15 px-4 py-2.5 text-center text-sm font-bold text-amber-300']) }}>{{ __('DEMO CREDITS – NOT REAL USDT') }}</p>
@endif
