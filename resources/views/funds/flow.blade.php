<x-member-funds :member="$member" :summary="$summary" tab="flow" :title="__('Fund Flow')"
                :subtitle="__('Every demo amount on these boards, and every amount this ID carried to other boards.')">
    <section>
        @include('wallet.partials.ledger', ['isOut' => fn ($entry) => $entry->toAccount->type === \App\Enums\DemoAccountType::Wallet && $entry->toAccount->user_id === $member->id ? false : null])
    </section>
</x-member-funds>
