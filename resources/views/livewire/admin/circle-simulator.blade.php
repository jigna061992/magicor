<div class="space-y-6">
    <!-- Totals -->
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-stat-card :label="__('Members in simulation')" :value="number_format($totals['members'])" icon="users" />
        <x-stat-card :label="__('Boards (incl. recycles)')" :value="number_format($totals['boards'])" icon="circle" tone="slate" />
        <x-stat-card :label="__('Filled positions')" :value="number_format($totals['filled'])" icon="check" tone="green" />
        <x-stat-card :label="__('Rule Pending positions')" :value="number_format($totals['pending'])" icon="alert" tone="red" />
        <x-stat-card :label="__('Platform account')" :value="number_format($totals['platform']).' USDT'" icon="chart"
                     :hint="__('Amounts with no sponsor at that level. Simulation only.')" />
    </div>

    <div class="grid gap-6 lg:grid-cols-[320px_1fr]">
        <!-- Member picker -->
        <aside class="h-fit magic-panel">
            <x-spin-border />
            <div class="border-b border-white/10 p-4">
                <h2 class="font-semibold text-white">{{ __('Members') }}</h2>
                <label class="relative mt-3 block">
                    <span class="sr-only">{{ __('Search') }}</span>
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-mist-300" />
                    <input type="search" wire:model.live.debounce.400ms="search" maxlength="100" placeholder="{{ __('ID, name, email or code') }}"
                           class="w-full rounded-lg border-white/20 pl-9 text-sm focus:border-brand-500 focus:ring-brand-500">
                </label>
                @error('search') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
            </div>

            <ul class="divide-y divide-white/10">
                @forelse ($members as $member)
                    <li wire:key="member-{{ $member->id }}">
                        <button type="button" wire:click="selectUser({{ $member->id }})"
                                class="flex w-full items-center justify-between gap-2 px-4 py-2.5 text-left text-sm hover:bg-white/5 {{ $userId === $member->id ? 'bg-white/15' : '' }}">
                            <span class="min-w-0">
                                <span class="block truncate font-medium text-white">{{ $member->name }}</span>
                                <span class="block truncate text-xs text-mist-300">{{ $member->contactLabel() }}</span>
                            </span>
                            <span class="flex shrink-0 flex-col items-end gap-1">
                                @if ($member->in_simulation && ! $member->sponsor_id)
                                    <span class="rounded bg-gold-400 px-1.5 py-0.5 text-[10px] font-semibold text-brand-950">{{ __('No sponsor') }}</span>
                                @endif
                                @if ($member->in_simulation)
                                    <span class="rounded bg-white/15 px-1.5 py-0.5 text-[10px] font-semibold text-gold-300">{{ __('In circles') }}</span>
                                @endif
                                @unless ($member->is_active)
                                    <span class="rounded bg-rose-400/15 px-1.5 py-0.5 text-[10px] font-semibold text-rose-300">{{ __('Inactive') }}</span>
                                @endunless
                            </span>
                        </button>
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-sm text-mist-300">{{ __('No members found.') }}</li>
                @endforelse
            </ul>

            @if ($members->hasPages())
                <div class="border-t border-white/10 p-3">{{ $members->links() }}</div>
            @endif
        </aside>

        <!-- Selected member -->
        <section class="min-w-0 space-y-6">
            @error('userId') <p class="text-sm text-rose-300">{{ $message }}</p> @enderror

            @if (! $selected)
                <div class="rounded-xl border border-dashed border-white/20 bg-white/5 px-6 py-16 text-center text-sm text-mist-300">
                    {{ __('Select a member on the left to view their circles.') }}
                </div>
            @else
                <dl class="grid gap-4 magic-panel p-4 sm:grid-cols-2 lg:grid-cols-4">
                    <x-spin-border />
                    <div>
                        <dt class="text-xs font-medium text-mist-300">{{ __('Member') }}</dt>
                        <dd class="font-semibold text-white">{{ $selected->name }}</dd>
                        <dd class="text-xs text-mist-300">{{ $selected->contactLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-mist-300">{{ __('Referral code') }}</dt>
                        <dd class="font-mono font-semibold text-white">{{ $selected->referral_code ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-mist-300">{{ __('Sponsor 1 (direct sponsor)') }}</dt>
                        <dd class="font-semibold text-white">{{ $selected->sponsor?->name ?? ($selected->join_sequence ? __('No sponsor (amounts go to platform account)') : '—') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-mist-300">{{ __('Direct referrals') }}</dt>
                        <dd class="font-semibold text-white">{{ $selected->referrals_count }}</dd>
                    </div>
                </dl>

                <p class="text-xs text-mist-300">
                    {{ __('View only. Positions fill automatically when members join with a referral code and when IDs recycle to their sponsor. Hover a position to see its source reference.') }}
                </p>

                @include('circles.partials.board')

                @include('circles.partials.events')
            @endif
        </section>
    </div>
</div>
