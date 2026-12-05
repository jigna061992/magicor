<?php

namespace App\Http\Controllers;

use App\Enums\CircleEventType;
use App\Models\User;
use App\Services\Circle\CircleHistoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CircleActivityController extends Controller
{
    public function __construct(private readonly CircleHistoryService $history)
    {
    }

    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        return view('circles.activity', [
            'events' => $this->history->getUserCircleHistory($request->user(), $filters['type']),
            'filters' => $filters,
            'admin' => false,
        ]);
    }

    public function adminIndex(Request $request): View
    {
        Gate::authorize('viewAny', User::class);
        $filters = $this->filters($request);

        return view('circles.activity', [
            'events' => $this->history->getCircleActivityLog($filters['type'], $filters['search']),
            'filters' => $filters,
            'admin' => true,
        ]);
    }

    /**
     * @return array{type: ?CircleEventType, search: ?string}
     */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::enum(CircleEventType::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        return [
            'type' => isset($data['type']) ? CircleEventType::from($data['type']) : null,
            'search' => $data['search'] ?? null,
        ];
    }
}
