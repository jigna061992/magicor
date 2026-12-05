<x-admin-funds :summary="$summary" tab="ledger" :title="__('Fund Flow')" :subtitle="__('Where every demo credit of the platform went.')">
    <section>
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 pt-5 sm:px-6">
            <h2 class="font-semibold text-white">{{ __('Full ledger') }} <span class="text-mist-300">({{ number_format($entries->total()) }})</span></h2>
            <a href="{{ route('admin.funds.export', array_filter($filters, fn ($value) => $value !== null)) }}" class="rounded-lg border border-brand-400/40 px-4 py-2 text-sm font-semibold text-gold-300 hover:bg-white/10">{{ __('Export CSV') }}</a>
        </div>
        @include('wallet.partials.ledger', ['isOut' => fn () => null, 'searchable' => true])
    </section>
</x-admin-funds>
