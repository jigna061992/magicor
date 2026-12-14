{{-- Admin: give demo funds to a member's Activation Fund, and approve or reject members' fund requests (client 2026-12-14). --}}
<x-app-layout>
    <x-slot name="title">{{ __('Activation Fund') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-xl font-semibold text-white">{{ __('Activation Fund') }}</h1>
            <p class="mt-1 text-sm text-mist-300">{{ __('Give demo credits to a member\'s Activation Fund, or answer a member\'s request. The member can then activate their own or any other ID with it. SIMULATION ONLY: no real USDT.') }}</p>
        </div>
    </x-slot>

    <x-tab-card class="mb-5 md:mb-7" :items="[
        [__('Give fund & requests'), route('admin.fund-transfers.index'), true],
        [__('History'), route('admin.activation-fund'), false],
    ]" />

    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="magic-panel p-4"><x-spin-border /><p class="text-xs text-mist-300">{{ __('Waiting for approval') }}</p><p class="text-2xl font-bold text-gold-300">{{ number_format($counts['pending']) }}</p></div>
        <div class="magic-panel p-4"><x-spin-border /><p class="text-xs text-mist-300">{{ __('Approved / given') }}</p><p class="text-2xl font-bold text-emerald-300">{{ number_format($counts['approved']) }}</p></div>
        <div class="magic-panel p-4"><x-spin-border /><p class="text-xs text-mist-300">{{ __('Rejected') }}</p><p class="text-2xl font-bold text-rose-300">{{ number_format($counts['rejected']) }}</p></div>
        <div class="magic-panel p-4"><x-spin-border /><p class="text-xs text-mist-300">{{ __('Total given (USDT demo)') }}</p><p class="text-2xl font-bold text-white">{{ number_format($counts['given_amount'], 2) }}</p></div>
    </div>

    {{-- Give a fund directly --}}
    <x-give-fund-form />

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.fund-transfers.index') }}" class="mb-6 grid gap-3 magic-panel p-4 sm:grid-cols-2 lg:grid-cols-[1fr_200px_auto]">
        <x-spin-border />
        <label class="relative block">
            <span class="sr-only">{{ __('Search') }}</span>
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-mist-300" />
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="100" placeholder="{{ __('FND-000001, name, username or email') }}"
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
            <a href="{{ route('admin.fund-transfers.index', ['status' => '']) }}" class="rounded-lg border border-white/20 px-4 py-2 text-sm font-medium text-mist-200 hover:bg-white/5">{{ __('All') }}</a>
        </div>
    </form>

    {{-- Table --}}
    <div class="magic-panel">
        <x-spin-border />
        <x-scroll-hint />
        <div class="magic-scroll overflow-x-auto" tabindex="0" role="region" aria-label="{{ __('Fund transfers table') }}">
            <table class="w-full min-w-[960px] divide-y divide-white/10 text-sm">
                <thead class="bg-white/5 text-left text-xs font-semibold uppercase tracking-wide text-mist-200">
                    <tr>
                        <th scope="col" class="px-2 py-3 pl-4">{{ __('Reference') }}</th>
                        <th scope="col" class="px-2 py-3">{{ __('Member') }}</th>
                        <th scope="col" class="px-2 py-3">{{ __('From') }}</th>
                        <th scope="col" class="px-2 py-3 text-right">{{ __('Asked') }}</th>
                        <th scope="col" class="px-2 py-3 text-right">{{ __('Amount') }}</th>
                        <th scope="col" class="px-2 py-3">{{ __('Date') }}</th>
                        <th scope="col" class="px-2 py-3">{{ __('Status') }}</th>
                        <th scope="col" class="py-3 pl-2 pr-4">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10">
                    @forelse ($funds as $fund)
                        @php
                            $state = $fund->status->value;
                            $tone = $state === 'pending' ? 'text-gold-300' : ($state === 'approved' ? 'text-emerald-300' : 'text-rose-300');
                        @endphp
                        <tr class="align-top hover:bg-white/5">
                            <td class="whitespace-nowrap py-3 pl-4 pr-2 font-mono text-xs text-mist-100">{{ $fund->reference() }}</td>
                            <td class="max-w-[13rem] px-2 py-3">
                                <p class="truncate font-semibold text-white">{{ $fund->user->name }} <span class="font-normal text-mist-300">(ID {{ $fund->user->id }})</span></p>
                                <p class="truncate text-xs text-mist-200">{{ $fund->user->email ?? $fund->user->username }}</p>
                                @if ($fund->note)<p class="mt-1 text-xs text-mist-200">{{ __('Note') }}: {{ $fund->note }}</p>@endif
                            </td>
                            <td class="px-2 py-3 text-mist-100">{{ $fund->isFromAdmin() ? __('Given by admin') : __('Member request') }}</td>
                            <td class="whitespace-nowrap px-2 py-3 text-right tabular-nums text-mist-100">{{ $fund->requested_amount !== null ? number_format((float) $fund->requested_amount, 2) : '—' }}</td>
                            <td class="whitespace-nowrap px-2 py-3 text-right tabular-nums text-white">{{ number_format((float) $fund->amount, 2) }}</td>
                            <td class="whitespace-nowrap px-2 py-3 text-mist-100">{{ $fund->created_at->format('d M Y') }}<span class="block text-xs text-mist-300">{{ $fund->created_at->format('H:i') }}</span></td>
                            <td class="px-2 py-3">
                                <span class="inline-flex rounded-full bg-night-950/55 px-2.5 py-0.5 text-xs font-semibold {{ $tone }}">{{ __($fund->status->label()) }}</span>
                                @if ($state !== 'pending')
                                    <p class="mt-1 text-xs text-mist-300">{{ $fund->reviewer?->name ?? '—' }} · {{ $fund->reviewed_at?->format('d M Y H:i') }}</p>
                                @endif
                                @if ($state === 'rejected' && $fund->rejection_reason)
                                    <p class="mt-1 max-w-[12rem] text-xs text-rose-300">{{ $fund->rejection_reason }}</p>
                                @endif
                            </td>
                            <td class="py-3 pl-2 pr-4">
                                @if ($state === 'pending')
                                    <div class="w-[13rem] space-y-2">
                                        <form method="POST" action="{{ route('admin.fund-transfers.approve', $fund) }}" data-submit-once class="space-y-2"
                                              onsubmit="return confirm(@js(__('Approve :ref and give the fund to :name?', ['ref' => $fund->reference(), 'name' => $fund->user->name])))">
                                            @csrf
                                            <input type="text" inputmode="decimal" name="amount" value="{{ (int) old('fund_id') === $fund->id ? old('amount') : $fund->amount }}" required maxlength="12"
                                                   aria-label="{{ __('Amount to give') }}" class="w-full rounded-lg border-white/20 text-xs">
                                            @if ((int) old('fund_id') === $fund->id) <x-input-error :messages="$errors->get('amount')" /> @endif
                                            <input type="hidden" name="fund_id" value="{{ $fund->id }}">
                                            <button type="submit" data-busy-label="{{ __('Approving…') }}" class="inline-flex min-h-[2.25rem] w-full items-center justify-center rounded-lg bg-gold-400 px-2 text-xs font-bold text-brand-950 hover:bg-gold-300">{{ __('Approve') }}</button>
                                        </form>

                                        <details class="group" @if ($errors->has('rejection_reason') && (int) old('fund_id') === $fund->id) open @endif>
                                            <summary class="flex min-h-[2.25rem] cursor-pointer list-none items-center justify-center rounded-lg border border-rose-400/50 px-2 text-xs font-bold text-rose-300 hover:bg-rose-400/10">{{ __('Reject') }}</summary>
                                            <form method="POST" action="{{ route('admin.fund-transfers.reject', $fund) }}" data-submit-once class="mt-2 space-y-2">
                                                @csrf
                                                <input type="hidden" name="fund_id" value="{{ $fund->id }}">
                                                <input type="text" name="rejection_reason" value="{{ (int) old('fund_id') === $fund->id ? old('rejection_reason') : '' }}" required minlength="3" maxlength="255"
                                                       placeholder="{{ __('Reason (the member sees this)') }}" aria-label="{{ __('Rejection reason') }}" class="w-full rounded-lg border-white/20 text-xs">
                                                @if ((int) old('fund_id') === $fund->id) <x-input-error :messages="$errors->get('rejection_reason')" /> @endif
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
                        <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-mist-300">{{ __('Nothing here yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-4">{{ $funds->links() }}</div>
    </div>
</x-app-layout>