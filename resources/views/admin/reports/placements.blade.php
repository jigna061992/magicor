<x-circle-reports :tab="($filters['status'] ?? null) === 'waiting' ? 'waiting' : 'placements'" :title="__('Placement audit')" :subtitle="__('Every ID that went from one board to another, newest first.')">
    @include('placements.list', ['searchable' => true])
</x-circle-reports>
