@php
$max = \App\Support\ChartPath::axisMax(max(array_column($growth, 'total')));
$line = \App\Support\ChartPath::line(array_column($growth, 'total'), 100, 100, $max);
$last = count($growth) - 1;
$day = fn (string $date) => \Illuminate\Support\Carbon::parse($date)->format('d M');
$points = array_map(fn (array $p) => [$day($p['date']), $p['total'], $p['new']], $growth);
@endphp

<div class="grid min-w-0 gap-5 md:grid-cols-2 xl:grid-cols-[1.1fr_1.2fr_1.05fr] 2xl:grid-cols-[5fr_4fr_3fr]">
    <section class="magic-neon min-w-0 p-4 sm:p-5 md:col-span-2 xl:col-span-1">
        <x-spin-border />
        <div class="chart-head">
            <h2><x-glow-icon name="chart" class="h-7 w-7" /> {{ __('Joining Growth') }}</h2>
            <select wire:model.live="days" class="chart-select" aria-label="{{ __('Period of Joining Growth') }}">
                @foreach (\App\Livewire\Admin\DashboardCharts::GROWTH_DAYS as $option) <option value="{{ $option }}">{{ __('Last :days Days', ['days' => $option]) }}</option> @endforeach
            </select>
        </div>
        <div class="growth" wire:key="growth-{{ $days }}" x-data="growthChart(@js($points), {{ $max }})">
            <div class="growth-y" aria-hidden="true">@foreach ([4, 3, 2, 1, 0] as $part) <span>{{ number_format($max / 4 * $part) }}</span> @endforeach</div>
            <div class="growth-plot" x-ref="plot" tabindex="0" role="img"
                 aria-label="{{ __('Registered demo members: :from on :first, :to on :last. Arrow keys show each day.', ['from' => $points[0][1], 'first' => $points[0][0], 'to' => $points[$last][1], 'last' => $points[$last][0]]) }}"
                 @pointermove="move" @pointerdown="move" @pointerleave="at = null" @blur="at = null" @keydown.left.prevent="step(-1)" @keydown.right.prevent="step(1)">
                <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                    <defs>
                        <linearGradient id="growth-line" x1="0" x2="100" y1="0" y2="0" gradientUnits="userSpaceOnUse"><stop stop-color="#a13dff" /><stop offset=".55" stop-color="#e58a4a" /><stop offset="1" stop-color="#ffc93c" /></linearGradient>
                        <linearGradient id="growth-fade" x1="0" x2="0" y1="0" y2="1"><stop stop-color="#e58a4a" stop-opacity=".5" /><stop offset="1" stop-color="#7a22d6" stop-opacity=".04" /></linearGradient>
                    </defs>
                    @foreach ([0, 25, 50, 75, 100] as $y) <path d="M0 {{ $y }}H100" stroke="#fff" stroke-opacity=".12" vector-effect="non-scaling-stroke" /> @endforeach
                    <path d="{{ $line }} L100 100 L0 100 Z" fill="url(#growth-fade)" />
                    <path d="{{ $line }}" fill="none" stroke="url(#growth-line)" stroke-width="2.5" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                </svg>
                <span class="growth-dot" style="left:100%;top:{{ 100 - $points[$last][1] / $max * 100 }}%"></span>
                <template x-if="at !== null">
                    <div>
                        <span class="growth-cross" :style="`left:${x}%`"></span>
                        <span class="growth-dot" :style="`left:${x}%;top:${100 - points[at][1] / max * 100}%`"></span>
                        <span class="growth-tip" :style="`left:${x}%;--shift:${-x}%`"><b x-text="points[at][1]"></b> {{ __('members') }}<small><span x-text="points[at][0]"></span> · +<span x-text="points[at][2]"></span> {{ __('new') }}</small></span>
                    </div>
                </template>
            </div>
            <div class="growth-x" aria-hidden="true">@foreach ([0, 1 / 3, 2 / 3, 1] as $part) @php($i = (int) round($last * $part)) <span style="left:{{ round($i / $last * 100, 2) }}%;--shift:-{{ round($i / $last * 100) }}%">{{ $points[$i][0] }}</span> @endforeach</div>
        </div>
    </section>

    <section class="magic-neon min-w-0 p-4 sm:p-5">
        <x-spin-border />
        <div class="chart-head">
            <h2><x-glow-icon name="pie" class="h-7 w-7" /> {{ __('Income Distribution') }}</h2>
            <select wire:model.live="income" class="chart-select" aria-label="{{ __('Period of Income Distribution') }}"><option value="all">{{ __('All Time') }}</option><option value="month">{{ __('This Month') }}</option></select>
        </div>
        <x-income-donut :rows="$distribution['rows']" />
        <p class="mt-4 text-xs text-mist-200">{{ $distribution['total'] > 0 ? __('Demo income paid: :total USDT. Simulation only.', ['total' => number_format($distribution['total'], 2)]) : __('No demo income in this period yet.') }}</p>
    </section>

    <section class="magic-neon min-w-0 p-4 sm:p-5">
        <x-spin-border />
        <div class="chart-head">
            <h2><x-glow-icon name="repeat" class="h-7 w-7" /> {{ __('Circle Activity') }}</h2>
            <select wire:model.live="activity" class="chart-select" aria-label="{{ __('Period of Circle Activity') }}"><option value="month">{{ __('This Month') }}</option><option value="all">{{ __('All Time') }}</option></select>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-4">
            <div class="relative h-32 w-32 shrink-0" title="{{ __(':done of :all boards completed', ['done' => $circles['completed'], 'all' => $circles['started']]) }}">
                <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90" aria-hidden="true">
                    <circle cx="50" cy="50" r="44" fill="none" stroke="#7a3fd0" stroke-opacity=".45" stroke-width="7" />
                    @if ($circles['percent']) <circle cx="50" cy="50" r="44" fill="none" stroke="#ffc13b" stroke-width="7" stroke-linecap="round" pathLength="100" stroke-dasharray="{{ $circles['percent'] }} 100" /> @endif
                </svg>
                <span class="absolute inset-0 grid place-content-center text-center text-[11px] leading-tight text-mist-100"><b class="text-2xl text-white">{{ $circles['percent'] }}%</b>{{ __('Boards') }}<br>{{ __('completed') }}</span>
            </div>
            <dl class="min-w-[6.5rem] flex-1 space-y-2.5 text-[13px] text-mist-200">
                @foreach ([
                    ['circle', __('Next Circle'), $circles['next'] ? '#'.$circles['next']->level : __('All open')],
                    ['rocket', __('Upgrades'), number_format($circles['upgrades'])],
                    ['repeat', __('Recycles'), number_format($circles['recycles'])],
                ] as [$icon, $name, $value])
                    <div class="chart-fact"><x-glow-icon :name="$icon" tone="violet" /><div><dt>{{ $name }}</dt><dd>{{ $value }}</dd></div></div>
                @endforeach
            </dl>
        </div>
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs leading-snug text-mist-200"><b class="text-white">{{ __(':open of :all', ['open' => $circles['opened'], 'all' => count(config('magicor.circle_amounts'))]) }}</b> {{ __('circles opened') }}<br>{{ __('5 to 81,920 USDT demo') }}</p>
            <a href="{{ route('admin.circles.index') }}" class="gold-pill">{{ __('View Details') }} <span aria-hidden="true">&rarr;</span></a>
        </div>
    </section>
</div>
