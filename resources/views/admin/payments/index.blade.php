{{-- Admin: manual USDT payments submitted by members. Check the transaction on the explorer, then approve or reject. --}}
<x-app-layout>
    <x-slot name="title">{{ __('Payments') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-xl font-semibold text-white">{{ __('Payments') }}</h1>
            <p class="mt-1 text-sm text-mist-300">{{ __('Open the transaction on the explorer and check the receiver, the amount and the network. Approve activates the member\'s ID in Circle 1.') }}</p>
        </div>
    </x-slot>

    <x-flash-messages />

    {{-- Receiving wallet + counts --}}
    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="magic-panel p-4">
            <x-spin-border />
            <p class="text-xs text-mist-300">{{ __('Waiting for approval') }}</p>
            <p class="text-2xl font-bold text-gold-300">{{ number_format($counts['pending']) }}</p>
        </div>
        <div class="magic-panel p-4">
            <x-spin-border />
            <p class="text-xs text-mist-300">{{ __('Approved') }}</p>
            <p class="text-2xl font-bold text-emerald-300">{{ number_format($counts['approved']) }}</p>
        </div>
        <div class="magic-panel p-4">
            <x-spin-border />
            <p class="text-xs text-mist-300">{{ __('Rejected') }}</p>
            <p class="text-2xl font-bold text-rose-300">{{ number_format($counts['rejected']) }}</p>
        </div>
        <div class="magic-panel p-4">
            <x-spin-border />
            <p class="text-xs text-mist-300">{{ __('Approved amount (USDT)') }}</p>
            <p class="text-2xl font-bold text-white">{{ number_format($counts['approved_amount'], 2) }}</p>
        </div>
    </div>

    <p class="mb-6 rounded-xl border border-white/15 bg-black/25 px-4 py-3 text-xs text-mist-200">
        <span class="text-mist-300">{{ __('Company wallet') }} ({{ $network }}):</span>
        <span class="break-all font-mono text-mist-100">{{ $wallet !== '' ? $wallet : __('not set (MAGICOR_PAY_WALLET)') }}</span>
    </p>

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.payments.index') }}" class="mb-6 grid gap-3 magic-panel p-4 sm:grid-cols-2 lg:grid-cols-[1fr_200px_auto]">
        <x-spin-border />
        <label class="relative block">
            <span class="sr-only">{{ __('Search') }}</span>
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-mist-300" />
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="100"
                   placeholder="{{ __('PAY-000001, name, email or TxID') }}"
                   class="w-full rounded-lg border-white/20 pl-9 text-sm focus:border-brand-500 focus:ring-brand-500">
        </label>

        <select name="status" aria-label="{{ __('Status') }}" class="rounded-lg border-white/20 text-sm focus:border-brand-500 focus:ring-brand-500">
            <option value="">{{ __('All statuses') }}</option>
            @foreach (\App\Enums\PaymentStatus::cases() as $case)
                <option value="{{ $case->value }}" @selected(($filters['status'] ?? '') === $case->value)>{{ __($case->label()) }}</option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-gold-400 px-4 py-2 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Filter') }}</button>
            <a href="{{ route('admin.payments.index', ['status' => '']) }}" class="rounded-lg border border-white/20 px-4 py-2 text-sm font-medium text-mist-200 hover:bg-white/5">{{ __('All') }}</a>
        </div>
    </form>

    {{-- Table --}}
    <div class="magic-panel" x-data>
        <x-spin-border />
        <x-scroll-hint />
        <div class="magic-scroll overflow-x-auto" tabindex="0" role="region" aria-label="{{ __('Payments table') }}">
            <table class="w-full min-w-[960px] divide-y divide-white/10 text-sm">
                <thead class="bg-white/5 text-left text-xs font-semibold uppercase tracking-wide text-mist-200">
                    <tr>
                        <th scope="col" class="px-2 py-3 pl-4">{{ __('Reference') }}</th>
                        <th scope="col" class="px-2 py-3">{{ __('Member') }}</th>
                        <th scope="col" class="px-2 py-3 text-right">{{ __('Amount') }}</th>
                        <th scope="col" class="px-2 py-3">{{ __('Transaction') }}</th>
                        <th scope="col" class="px-2 py-3">{{ __('Submitted') }}</th>
                        <th scope="col" class="px-2 py-3">{{ __('Status') }}</th>
                        <th scope="col" class="py-3 pl-2 pr-4">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10">
                    @forelse ($payments as $payment)
                        @php
                            $state = $payment->status->value;
                            $tone = $state === 'pending' ? 'text-gold-300' : ($state === 'approved' ? 'text-emerald-300' : 'text-rose-300');
                        @endphp
                        <tr class="align-top hover:bg-white/5">
                            <td class="whitespace-nowrap py-3 pl-4 pr-2 font-mono text-xs text-mist-100">{{ $payment->reference() }}</td>
                            <td class="max-w-[13rem] px-2 py-3">
                                <p class="truncate font-semibold text-white">{{ $payment->user->name }}</p>
                                <p class="truncate text-xs text-mist-200">{{ $payment->user->email }}</p>
                                <p class="text-xs text-mist-300">{{ __('Sponsor') }}: {{ $payment->user->sponsor?->name ?? '—' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-2 py-3 text-right tabular-nums text-white">{{ number_format($payment->amount, 2) }}</td>
                            <td class="max-w-[16rem] px-2 py-3">
                                <p class="break-all font-mono text-xs text-mist-100">{{ $payment->tx_hash }}</p>
                                @if ($explorer !== '')
                                    <a href="{{ $explorer.$payment->tx_hash }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-gold-300 hover:underline">{{ __('Open on explorer') }} ↗</a>
                                @endif
                                @if ($payment->sender_wallet)
                                    <p class="mt-1 break-all font-mono text-[11px] text-mist-300">{{ __('From') }}: {{ $payment->sender_wallet }}</p>
                                @endif
                                @if ($payment->note)
                                    <p class="mt-1 text-xs text-mist-200">{{ __('Note') }}: {{ $payment->note }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-2 py-3 text-mist-100">{{ $payment->created_at->format('d M Y') }}<span class="block text-xs text-mist-300">{{ $payment->created_at->format('H:i') }}</span></td>
                            <td class="px-2 py-3">
                                <span class="inline-flex rounded-full bg-night-950/55 px-2.5 py-0.5 text-xs font-semibold {{ $tone }}">{{ __($payment->status->label()) }}</span>
                                @if ($state !== 'pending')
                                    <p class="mt-1 text-xs text-mist-300">{{ $payment->reviewer?->name ?? '—' }} · {{ $payment->reviewed_at?->format('d M Y H:i') }}</p>
                                @endif
                                @if ($state === 'rejected' && $payment->rejection_reason)
                                    <p class="mt-1 max-w-[12rem] text-xs text-rose-300">{{ $payment->rejection_reason }}</p>
                                @endif
                            </td>
                            <td class="py-3 pl-2 pr-4">
                                @if ($state === 'pending')
                                    <div class="w-[13rem] space-y-2">
                                        <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" data-submit-once
                                              onsubmit="return confirm(@js(__('Approve :ref and activate :name?', ['ref' => $payment->reference(), 'name' => $payment->user->name])))">
                                            @csrf
                                            <button type="submit" data-busy-label="{{ __('Approving…') }}" class="inline-flex min-h-[2.25rem] w-full items-center justify-center rounded-lg bg-gold-400 px-2 text-xs font-bold text-brand-950 hover:bg-gold-300">{{ __('Approve') }}</button>
                                        </form>

                                        <details class="group" @if ($errors->has('rejection_reason') && (int) old('payment_id') === $payment->id) open @endif>
                                            <summary class="flex min-h-[2.25rem] cursor-pointer list-none items-center justify-center rounded-lg border border-rose-400/50 px-2 text-xs font-bold text-rose-300 hover:bg-rose-400/10">{{ __('Reject') }}</summary>
                                            <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" data-submit-once class="mt-2 space-y-2">
                                                @csrf
                                                <input type="hidden" name="payment_id" value="{{ $payment->id }}">
                                                <input type="text" name="rejection_reason" value="{{ (int) old('payment_id') === $payment->id ? old('rejection_reason') : '' }}" required minlength="3" maxlength="255"
                                                       placeholder="{{ __('Reason (the member sees this)') }}" aria-label="{{ __('Rejection reason') }}" class="w-full rounded-lg border-white/20 text-xs">
                                                @if ((int) old('payment_id') === $payment->id)
                                                    <x-input-error :messages="$errors->get('rejection_reason')" />
                                                @endif
                                                <button type="submit" data-busy-label="{{ __('Rejecting…') }}" class="inline-flex min-h-[2.25rem] w-full items-center justify-center rounded-lg bg-rose-500 px-2 text-xs font-bold text-white hover:bg-rose-400">{{ __('Confirm reject') }}</button>
                                            </form>
                                        </details>
                                    </div>
                                @else
                                    <span class="text-xs text-mist-300">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-mist-200">{{ __('No payments match these filters.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($payments->hasPages())
            <div class="border-t border-white/10 px-5 py-3">
                {{ $payments->links() }}
            </div>
        @endif
    </div>
</x-app-layout>