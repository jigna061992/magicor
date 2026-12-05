<x-app-layout>
    <x-slot name="title">{{ __('Users') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-xl font-semibold text-white">{{ __('User Management') }}</h1>
            <p class="mt-1 text-sm text-mist-300">{{ __('View opens the member\'s dashboard. There you can also deactivate them. Only inactive users can be deleted.') }}</p>
        </div>
    </x-slot>

    <!-- Filters -->
    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-6 grid gap-3 magic-panel p-4 sm:grid-cols-2 lg:grid-cols-[1fr_180px_180px_auto]">
        <x-spin-border />
        <label class="relative block">
            <span class="sr-only">{{ __('Search') }}</span>
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-mist-300" />
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="100"
                   placeholder="{{ __('ID, name, email or code') }}"
                   class="w-full rounded-lg border-white/20 pl-9 text-sm focus:border-brand-500 focus:ring-brand-500">
        </label>

        <select name="status" aria-label="{{ __('Status') }}" class="rounded-lg border-white/20 text-sm focus:border-brand-500 focus:ring-brand-500">
            <option value="">{{ __('All statuses') }}</option>
            <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('Active') }}</option>
            <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>{{ __('Inactive') }}</option>
        </select>

        <select name="role" aria-label="{{ __('Role') }}" class="rounded-lg border-white/20 text-sm focus:border-brand-500 focus:ring-brand-500">
            <option value="">{{ __('All roles') }}</option>
            @foreach ($roles as $value => $label)
                <option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-gold-400 px-4 py-2 text-sm font-semibold text-brand-950 hover:bg-gold-300">{{ __('Filter') }}</button>
            @if (array_filter($filters))
                <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-white/20 px-4 py-2 text-sm font-medium text-mist-200 hover:bg-white/5">{{ __('Reset') }}</a>
            @endif
        </div>
    </form>

    <!-- Table: every column on every screen; narrow screens scroll it sideways -->
    <div class="magic-panel" x-data>
        <x-spin-border />
        <x-scroll-hint />
        <div class="magic-scroll overflow-x-auto" tabindex="0" role="region" aria-label="{{ __('Users table') }}">
            <table class="w-full min-w-[970px] divide-y divide-white/10 text-sm">
                <thead class="bg-white/5 text-left text-xs font-semibold uppercase tracking-wide text-mist-200">
                    <tr>
                        @foreach ([__('ID'), __('User'), __('Sponsor'), __('Status'), __('Joined'), __('Circle 1 now')] as $heading)
                            <th scope="col" class="px-2 py-3 first:pl-4">{{ $heading }}</th>
                        @endforeach
                        @foreach ([__('Income'), __('Club Fund'), __('Pending')] as $heading)
                            <th scope="col" class="px-2 py-3 text-right">{{ $heading }}</th>
                        @endforeach
                        <th scope="col" class="py-3 pl-2 pr-4">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10">
                    @forelse ($users as $row)
                        @php
                            $total = $totals[$row->id];
                            $button = 'inline-flex min-h-[2.25rem] items-center justify-center rounded-lg px-2 text-xs font-bold';
                        @endphp
                        <tr class="hover:bg-white/5">
                            <td class="whitespace-nowrap py-3 pl-4 pr-2 tabular-nums text-mist-200">#{{ $row->id }}</td>
                            <td class="max-w-[12.5rem] px-2 py-3">
                                <p class="truncate font-semibold text-white">{{ $row->name }}</p>
                                <p class="truncate text-xs text-mist-200">{{ $row->contactLabel() }}</p>
                                <p class="text-xs text-mist-300">{{ $row->role->label() }}</p>
                            </td>
                            <td class="max-w-[7rem] truncate px-2 py-3 text-mist-100">{{ $row->sponsor?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-2 py-3"><x-status-badge :active="$row->is_active" /></td>
                            <td class="whitespace-nowrap px-2 py-3 text-mist-100">{{ $row->created_at->format('d M Y') }}<span class="block text-xs text-mist-300">{{ $row->last_login_at ? __('Login :when', ['when' => $row->last_login_at->diffForHumans()]) : __('Never logged in') }}</span></td>
                            <td class="whitespace-nowrap px-2 py-3 text-mist-100">{{ match ($total['recycle']) { null => $row->isSuperAdmin() ? '—' : __('Pending Activation'), 0 => __('First board'), default => __('Recycle :n', ['n' => $total['recycle']]) } }}</td>
                            @foreach (['income', 'club_fund', 'pending'] as $key)
                                <td class="whitespace-nowrap px-2 py-3 text-right tabular-nums {{ $total[$key] > 0 ? 'font-semibold text-white' : 'text-mist-300' }}">{{ number_format($total[$key], 2) }}</td>
                            @endforeach
                            <td class="py-3 pl-2 pr-4">
                                <div class="flex w-[9.5rem] gap-2">
                                    @unless ($row->isSuperAdmin())
                                        <a href="{{ route('admin.users.dashboard', $row) }}" aria-label="{{ __('View :name', ['name' => $row->name]) }}" class="{{ $button }} flex-1 bg-gold-400 text-brand-950 hover:bg-gold-300">{{ __('View') }}</a>
                                    @endunless
                                    @can('updateStatus', $row)
                                        @can('delete', $row)
                                            <form method="POST" action="{{ route('admin.users.destroy', $row) }}" class="flex flex-1">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="{{ __('Delete :name', ['name' => $row->name]) }}"
                                                        onclick="return confirm(@js(__('Delete :name? They disappear from the list and can never log in again. Their old boards and demo amounts stay as history.', ['name' => $row->name])))"
                                                        class="{{ $button }} w-full bg-rose-700 text-white hover:bg-rose-600">{{ __('Delete') }}</button>
                                            </form>
                                        @else
                                            <button type="button" aria-disabled="true" aria-label="{{ __('Delete :name', ['name' => $row->name]) }}" title="{{ __('Only inactive users can be deleted') }}"
                                                    @click="$dispatch('toast', @js(__('Open View and deactivate :name first, then delete.', ['name' => $row->name])))"
                                                    class="{{ $button }} flex-1 border border-white/25 bg-night-950/40 text-mist-300">{{ __('Delete') }}</button>
                                        @endcan
                                    @else
                                        <span class="self-center text-xs text-mist-200">{{ $row->is(auth()->user()) ? __('You') : __('Protected') }}</span>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-10 text-center text-sm text-mist-200">{{ __('No users match these filters.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-white/10 px-5 py-3">
                {{ $users->links() }}
            </div>
        @endif
    </div>

</x-app-layout>
