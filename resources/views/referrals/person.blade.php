<span class="font-semibold text-white">{{ $person->name }}</span>
<span class="ml-1 font-mono text-mist-200">{{ $person->referral_code }}</span>
<span class="ml-1 text-mist-300">{{ $person->created_at->format('d M Y') }}</span>
@unless ($person->is_active) <span class="ml-1 font-medium text-rose-300">{{ __('Inactive') }}</span> @endunless
