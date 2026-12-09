{{-- Message above the circles: Circle 1 is activated with a 5 USDT payment. No button here: the "Active" button is on the Circle 1 card. Hidden once the ID is active. --}}
@php
    $member = auth()->user();
@endphp
@unless ($member->isActivated())
    @php
        $obstacle = app(\App\Services\Referral\MemberJoinService::class)->joinObstacle($member, checkBalance: false);
        $waiting = \App\Models\PaymentRequest::where('user_id', $member->id)->where('status', \App\Enums\PaymentStatus::Pending)->exists();
    @endphp
    <section {{ $attributes->merge(['class' => 'magic-neon p-5 sm:p-6']) }}>
        <x-spin-border />
        <div class="min-w-0 max-w-3xl">
            <h2 class="font-semibold text-white">{{ __('ID Pending Activation') }}</h2>
            <p class="mt-1 text-sm text-mist-200">
                @if ($obstacle)
                    {{ $obstacle }}
                @elseif ($waiting)
                    {{ __('Your payment is waiting for admin approval. Circle 1 opens as soon as it is approved.') }}
                @else
                    {{ __('Circle 1 is activated with a 5 USDT payment. Press "Active" on the Circle 1 card, pay 5 USDT to the company wallet and submit your transaction details. After the admin approves the payment, your ID is active and the "View circle" button opens.') }}
                @endif
            </p>
        </div>
    </section>
@endunless