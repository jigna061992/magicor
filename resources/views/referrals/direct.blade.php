{{-- Members registered with this member's code (level 1 only). Expects a paginator $referrals. --}}
<h2 class="font-semibold text-white">{{ __('Direct referrals') }} <span class="text-mist-300">({{ $referrals->total() }})</span></h2>

@if ($referrals->isEmpty())
    <p class="mt-3 text-sm text-mist-300">{{ __('Nobody has joined with this code yet. Share the registration link to invite someone.') }}</p>
@else
    <x-scroll-hint />
    <div class="mt-4 magic-scroll overflow-x-auto">
        <table class="w-full min-w-[860px] text-left text-sm">
            <thead class="bg-white/5 text-mist-300">
                <tr>
                    @foreach ([__('User ID'), __('Name'), __('Email'), __('Referral code'), __('Registered'), __('Activation'), __('Activated on')] as $heading)
                        <th scope="col" class="px-4 py-2.5 font-medium">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-white/10">
                @foreach ($referrals as $person)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-mist-200">#{{ $person->id }}</td>
                        <td class="max-w-[14rem] truncate px-4 py-3 font-semibold text-white">{{ $person->name }}</td>
                        <td class="max-w-[16rem] truncate px-4 py-3 text-mist-200">{{ $person->email ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-mist-100">{{ $person->referral_code ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-mist-200">{{ $person->created_at->format('d M Y') }}</td>
                        <td class="whitespace-nowrap px-4 py-3"><x-activation-badge :member="$person" /></td>
                        <td class="whitespace-nowrap px-4 py-3 text-mist-200">{{ $person->activated_at?->format('d M Y') ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($referrals->hasPages()) <div class="mt-4">{{ $referrals->links() }}</div> @endif
@endif
