{{-- Admin form: give demo credits to a member's Activation Fund. --}}
<section class="magic-panel mb-6 p-4 sm:p-5">
    <x-spin-border />
    <h2 class="mb-3 font-semibold text-white">{{ __('Give a fund to a member') }}</h2>

    <form method="POST" action="{{ route('admin.fund-transfers.give') }}" data-submit-once class="grid gap-3 md:grid-cols-[1fr_12rem_1fr_auto] md:items-end"
          onsubmit="return confirm(@js(__('Give this demo fund to the member\'s Activation Fund?')))">
        @csrf

        <label class="block">
            <span class="mb-1 block text-xs text-mist-300">{{ __('Member ID, username or email') }}</span>
            <input type="text" name="member" value="{{ old('member') }}" required maxlength="100" class="w-full rounded-lg border-white/20 text-sm" @error('member') aria-invalid="true" @enderror>
            <x-input-error class="mt-1" :messages="$errors->get('member')" />
        </label>

        <label class="block">
            <span class="mb-1 block text-xs text-mist-300">{{ __('Amount (USDT demo)') }}</span>
            <input type="text" inputmode="decimal" name="amount" value="{{ old('amount') }}" required maxlength="12" placeholder="100" class="w-full rounded-lg border-white/20 text-sm" @error('amount') aria-invalid="true" @enderror>
            <x-input-error class="mt-1" :messages="$errors->get('amount')" />
        </label>

        <label class="block">
            <span class="mb-1 block text-xs text-mist-300">{{ __('Note') }} ({{ __('optional') }})</span>
            <input type="text" name="note" value="{{ old('note') }}" maxlength="255" class="w-full rounded-lg border-white/20 text-sm">
            <x-input-error class="mt-1" :messages="$errors->get('note')" />
        </label>

        <button type="submit" data-busy-label="{{ __('Please wait…') }}" class="rounded-lg bg-gold-400 px-4 py-2 text-sm font-bold text-brand-950 hover:bg-gold-300">{{ __('Give fund') }}</button>
    </form>
</section>