<x-member-funds :member="$member" :summary="$summary" tab="upgrades" :title="__('Upgrades')" :subtitle="__('Higher circles start by themselves. They cannot be bought.')">
    <div>@include('placements.upgrades-list')</div>
</x-member-funds>
