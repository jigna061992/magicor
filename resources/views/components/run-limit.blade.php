@props(['run'])

{{-- A run in which the admin distributed less than the new Club Fund money (client 2026-12-07). --}}
@if ($run->available_amount !== null && bccomp((string) $run->available_amount, (string) $run->inflow_amount, 2) > 0)
    <p {{ $attributes->merge(['class' => 'rounded-xl border border-gold-400/40 bg-gold-400/10 px-4 py-3 text-sm text-gold-100']) }}>
        {{ __('Amount set by the admin: :counted of :available demo USDT new Club Fund money was counted. The other :rest stays in the Club Fund for the next run.', [
            'counted' => number_format((float) $run->inflow_amount, 2),
            'available' => number_format((float) $run->available_amount, 2),
            'rest' => number_format((float) $run->available_amount - (float) $run->inflow_amount, 2),
        ]) }}
    </p>
@endif
