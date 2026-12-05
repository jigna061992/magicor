@props(['member', 'uplines', 'downlines'])

{{-- Sponsor 2, Sponsor 1, the member, Downline 1, Downline 2 in one line, as in the client's picture. --}}
@php
$row = fn (string $label, string $hint, $person, string $empty) => compact('label', 'hint', 'person', 'empty');
$noSponsor = __('Nobody: goes to the Company Account');
$noDownline = __('Nobody yet: the ID waits');
$isSelf = auth()->user()->is($member);
$line = [
    $row(__('Sponsor 2'), __('2nd upline'), $uplines->get(1), $noSponsor),
    $row(__('Sponsor 1'), __('Direct sponsor'), $uplines->get(0), $noSponsor),
    null,
    $row(__('Downline 1'), __('First member under :name', ['name' => $isSelf ? __('you') : $member->name]), $downlines->get(0), $noDownline),
    $row(__('Downline 2'), __('Next member, under Downline 1'), $downlines->get(1), $noDownline),
];
@endphp

<div {{ $attributes }}>
    <ol class="max-w-xl">
        @foreach ($line as $item)
            <li class="relative flex items-center gap-4 pb-5 last:pb-0">
                @unless ($loop->last) <span class="absolute left-7 top-12 h-full w-1 -translate-x-1/2 bg-gold-400" aria-hidden="true"></span> @endunless
                <span class="relative flex h-14 w-14 shrink-0 items-center justify-center rounded-full border-4 {{ $item === null ? 'border-white bg-gold-400 text-brand-950' : ($item['person'] ? 'border-gold-400 bg-brand-950 text-white' : 'border-dashed border-white/20 bg-white/5 text-mist-300') }}">
                    <x-icon name="user" class="h-6 w-6" />
                </span>
                @if ($item === null)
                    <div class="min-w-0 flex-1 rounded-xl bg-gold-400 px-4 py-3 text-brand-950">
                        <p class="break-words font-bold">{{ $member->name }}</p>
                        @if ($isSelf) <p class="text-sm">{{ __('You') }}</p> @endif
                    </div>
                @else
                    <div class="min-w-0 flex-1 rounded-xl border px-4 py-3 {{ $item['person'] ? 'border-gold-400/40 bg-gold-400/15' : 'border-dashed border-white/20' }}">
                        <p class="text-sm text-mist-100"><strong class="text-white">{{ $item['label'] }}</strong> · {{ $item['hint'] }}</p>
                        <p class="break-words {{ $item['person'] ? 'font-semibold text-white' : 'text-sm text-mist-200' }}">{{ $item['person']?->name ?? $item['empty'] }}</p>
                        @if ($item['person'] && ! $item['person']->is_active) <p class="text-sm text-rose-300">{{ __('Inactive: the ID goes to the next active member') }}</p> @endif
                    </div>
                @endif
            </li>
        @endforeach
    </ol>

    <details class="mt-5">
        <summary class="cursor-pointer text-sm font-semibold text-gold-300 hover:underline">{{ __('Show Sponsor and Downline 3 to 10') }}</summary>
        <div class="mt-3 grid gap-x-10 gap-y-4 text-sm sm:max-w-3xl sm:grid-cols-2">
            @foreach ([[__('Sponsor'), $uplines, $noSponsor], [__('Downline'), $downlines, $noDownline]] as [$label, $people, $empty])
                <dl class="divide-y divide-white/10">
                    @foreach (range(3, 10) as $n)
                        <div class="flex justify-between gap-4 py-2">
                            <dt class="whitespace-nowrap text-mist-200">{{ $label }} {{ $n }}</dt>
                            <dd class="min-w-0 break-words text-right {{ $people->has($n - 1) ? 'font-semibold text-white' : 'text-mist-200' }}">{{ $people->get($n - 1)?->name ?? $empty }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endforeach
        </div>
    </details>
</div>
