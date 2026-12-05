<div class="space-y-6">
    <x-join-circle />

    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        <x-stat-card :label="__('Highest circle')" :value="$summary['highest'] ?: '—'" icon="circle" />
        <x-stat-card :label="__('Circle 1 recycle')" :value="$summary['recycle'] ?? '—'" icon="clock" tone="slate" />
        <x-stat-card :label="__('Boards in total')" :value="$summary['boards']" icon="table" tone="slate" />
        <x-stat-card :label="__('Filled positions')" :value="$summary['filled']" icon="check" tone="green" />
    </div>

    @include('circles.partials.board')

    <x-how-it-works :steps="[
        [__('Join Circle 1'), __('You get a board with three positions, and your ID sits on your sponsor\'s board.')],
        [__('Positions fill'), __('New IDs take positions 1, 2 and 3. Each position has its own rule.')],
        [__('Recycle and upgrade'), __('A full board starts again as a recycle. Higher circles start only by automatic upgrade.')],
    ]" />

    @include('circles.partials.events')
</div>
