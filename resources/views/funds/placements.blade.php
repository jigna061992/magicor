<x-member-funds :member="$member" :summary="$summary" tab="placements" :title="__('Placements')" :subtitle="__('Where this ID was sent, and which IDs came to these boards.')">
    <section>@include('placements.list', ['searchable' => auth()->user()->isSuperAdmin()])</section>
</x-member-funds>
