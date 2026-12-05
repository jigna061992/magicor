{{--
    Filter form and ledger table. Expects $entries, $filters.
    $isOut: entry => true (left this account, −), false (arrived, +) or null (no sign).
    $searchable: show the member search. $fixedCategory: hide the category filter.
--}}
<form method="GET" class="flex flex-wrap items-end gap-3 p-4 sm:px-6">
    @php($input = 'rounded-lg border-white/20 text-sm focus:border-brand-500 focus:ring-brand-500')
    <label>
        <span class="mb-1 block text-sm text-mist-200">{{ __('Circle') }}</span>
        <select name="circle" class="{{ $input }}">
            <option value="">{{ __('All circles') }}</option>
            @foreach (range(1, 15) as $level)
                <option value="{{ $level }}" @selected((int) ($filters['circle'] ?? 0) === $level)>{{ __('Circle :n', ['n' => $level]) }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span class="mb-1 block text-sm text-mist-200">{{ __('Recycle') }}</span>
        <input type="number" name="recycle" min="0" max="65535" value="{{ $filters['recycle'] ?? '' }}" placeholder="{{ __('All') }}" title="{{ __('0 = first board') }}" class="{{ $input }} w-24">
    </label>
    @unless ($fixedCategory ?? false)
    <label>
        <span class="mb-1 block text-sm text-mist-200">{{ __('Category') }}</span>
        <select name="category" class="{{ $input }}">
            <option value="">{{ __('All categories') }}</option>
            @foreach (\App\Enums\LedgerCategory::cases() as $category)
                <option value="{{ $category->value }}" @selected(($filters['category'] ?? '') === $category->value)>{{ $category->label() }}</option>
            @endforeach
        </select>
    </label>
    @endunless
    @if ($searchable ?? false)
        <label><span class="mb-1 block text-sm text-mist-200">{{ __('Member') }}</span><input type="search" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('ID, name, email or code') }}" class="{{ $input }} w-44"></label>
    @endif
    <label><span class="mb-1 block text-sm text-mist-200">{{ __('From') }}</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="{{ $input }}"></label>
    <label><span class="mb-1 block text-sm text-mist-200">{{ __('To') }}</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="{{ $input }}"></label>
    <button type="submit" class="rounded-lg bg-gold-400 px-4 py-2 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Filter') }}</button>
    @if (array_filter($filters, fn ($value) => $value !== null)) <a href="{{ url()->current() }}" class="px-2 py-2 text-sm font-medium text-gold-300 hover:underline">{{ __('Clear') }}</a> @endif
    @if ($errors->any()) <p role="alert" class="w-full text-sm text-rose-300">{{ $errors->first() }}</p> @endif
</form>

@if ($entries->isEmpty())
    <p class="border-t border-white/10 px-6 py-10 text-center text-sm text-mist-300">{{ __('No transactions found.') }}</p>
@else
    <x-scroll-hint />
    <div class="magic-scroll overflow-x-auto border-t border-white/10">
        <table class="w-full min-w-[1000px] text-left text-sm">
            <thead class="bg-white/5 text-mist-300">
                <tr>
                    @foreach ([__('Transaction'), __('Circle'), __('Position'), __('Category'), __('From'), __('To')] as $heading)
                        <th scope="col" class="px-4 py-2.5 font-medium first:pl-6">{{ $heading }}</th>
                    @endforeach
                    <th scope="col" class="px-4 py-2.5 text-right font-medium">{{ __('Demo credits') }}</th>
                    <th scope="col" class="py-2.5 pl-4 pr-6 font-medium">{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/10">
                @foreach ($entries as $entry)
                    @php($out = $isOut($entry))
                    <tr class="align-top">
                        <td class="px-4 py-3 pl-6"><span class="font-mono font-semibold text-white">{{ $entry->reference() }}</span><span class="block text-xs text-mist-300">{{ $entry->created_at->format('d M Y, H:i') }}</span></td>
                        <td class="whitespace-nowrap px-4 py-3 text-mist-100">@if ($entry->circle) {{ $entry->circle->name }}<span class="block text-xs text-mist-300">{{ number_format((float) $entry->circle->amount) }} USDT {{ __('demo') }}</span> @else — @endif</td>
                        <td class="whitespace-nowrap px-4 py-3 text-mist-100">@if ($entry->tablePosition) {{ __('Position :n', ['n' => $entry->tablePosition->position_no]) }}<span class="block text-xs text-mist-300">{{ __('Magic Table') }}</span> @else {{ $entry->position ? __('Position :n', ['n' => $entry->position->position_no]) : '—' }}<span class="block text-xs text-mist-300">{{ $entry->membership?->boardLabel() }}</span> @endif<span class="block max-w-[12rem] truncate text-xs text-mist-300">{{ __('of :name', ['name' => $entry->ownerName()]) }}</span></td>
                        <td class="px-4 py-3 text-mist-100"><x-fund-badge :tone="$entry->category->tone()">{{ $entry->category->label() }}</x-fund-badge><span class="mt-1 block max-w-xs text-xs text-mist-300">{{ $entry->description }}</span></td>
                        <td class="px-4 py-3 text-mist-100">{{ $entry->senderLabel() }}</td>
                        <td class="px-4 py-3 text-mist-100">{{ $entry->toAccount->label() }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums {{ $out === false ? 'text-emerald-300' : 'text-mist-100' }}">{{ $out === null || $entry->fromAccount->type === \App\Enums\DemoAccountType::Issuer && $entry->category === \App\Enums\LedgerCategory::JoinEntry ? '' : ($out ? '−' : '+') }}{{ number_format((float) $entry->amount, 2) }}</td>
                        <td class="whitespace-nowrap py-3 pl-4 pr-6 text-mist-100">{{ $entry->statusLabel() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($entries->hasPages()) <div class="border-t border-white/10 px-6 py-3">{{ $entries->links() }}</div> @endif
@endif
