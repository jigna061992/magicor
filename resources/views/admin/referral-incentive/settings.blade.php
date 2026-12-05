<x-referral-incentive tab="settings" :title="__('Incentive settings')" :subtitle="__('The first values are those of the poster. Changes apply from the next run.')">
    <form method="POST" action="{{ route('admin.referral-incentive.settings') }}" class="space-y-6 p-5 sm:p-6">
        @csrf
        @method('PATCH')

        @if ($errors->any())
            <ul role="alert" class="space-y-1 rounded-lg border border-rose-300/50 bg-night-950/55 px-4 py-3 text-sm text-rose-200">
                @foreach ($errors->all() as $message) <li>{{ $message }}</li> @endforeach
            </ul>
        @endif

        <div class="space-y-3">
            @foreach ([
                ['is_enabled', __('Distribute every night'), __('When off, new Club Fund money is kept and shared by the first run after switching on.')],
                ['carry_forward_unpaid', __('Add what a tier could not pay to its next pool'), __('When off, it stays in the Club Fund and belongs to no tier.')],
            ] as [$name, $label, $hint])
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="{{ $name }}" value="1" @checked($errors->any() ? old($name) : $settings->$name) class="mt-0.5 h-5 w-5 rounded">
                    <span><span class="font-semibold text-white">{{ $label }}</span><span class="block text-sm text-mist-200">{{ $hint }}</span></span>
                </label>
            @endforeach
        </div>

        <label class="block max-w-xs">
            <span class="mb-1 block text-sm text-mist-100">{{ __('Share of the Club Fund (%)') }}</span>
            <input type="number" step="0.01" min="0" max="100" name="incentive_percent" value="{{ old('incentive_percent', (float) $settings->incentive_percent) }}" required class="w-full">
            <span class="mt-1 block text-xs text-mist-200">{{ __('Must equal the three tiers together.') }}</span>
        </label>

        <div class="grid gap-4 md:grid-cols-3">
            @foreach ($settings->tiers() as $no => $tier)
                <fieldset class="space-y-3 rounded-xl border border-white/20 bg-night-950/40 p-4">
                    <legend class="px-1 font-semibold text-white">{{ __('Incentive :n', ['n' => $no]) }}</legend>
                    @foreach ([
                        ["tier{$no}_percent", __('Share of the Club Fund (%)'), (float) $tier['percent'], '0.01'],
                        ["tier{$no}_required_directs", __('Active directs needed'), $tier['required'], '1'],
                        ["tier{$no}_cap", __('Maximum per member (demo USDT)'), (float) $tier['cap'], '0.01'],
                    ] as [$name, $label, $value, $step])
                        <label class="block">
                            <span class="mb-1 block text-sm text-mist-100">{{ $label }}</span>
                            <input type="number" min="0" step="{{ $step }}" name="{{ $name }}" value="{{ old($name, $value) }}" required class="w-full">
                        </label>
                    @endforeach
                </fieldset>
            @endforeach
        </div>

        <p class="text-sm text-mist-200">{{ __('Members who have already reached a tier keep it when you raise the number of directs.') }}</p>
        <button type="submit" class="magic-button h-12 px-6 text-sm">{{ __('Save') }}</button>
    </form>
</x-referral-incentive>
