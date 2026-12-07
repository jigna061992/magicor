<?php

namespace App\Http\Controllers;

use App\Models\Circle;
use App\Models\User;
use App\Services\MagicTable\MagicTableService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Magic Tables are view only: they open and fill automatically.
 */
class MagicTableController extends Controller
{
    public function __construct(private readonly MagicTableService $tables)
    {
    }

    public function index(Request $request): View
    {
        return view('magic-tables.index', ['items' => $this->tables->forUser($request->user())]);
    }

    /** Who sat on the member's own tables and where each amount went (client 2026-12-07). */
    public function activity(Request $request): View
    {
        $filters = $request->validate(['level' => ['nullable', 'integer', 'between:1,15']]);

        return view('magic-tables.activity', [
            'seats' => $this->tables->activityFor($request->user(), $filters),
            'taken' => $this->tables->seatsTakenBy($request->user()),
            'filters' => $filters,
        ]);
    }

    public function adminIndex(Request $request): View
    {
        Gate::authorize('viewAny', User::class);
        $level = (int) ($request->validate(['level' => ['nullable', 'integer', 'between:1,15']])['level'] ?? 1);

        return view('admin.magic-tables', [
            'circle' => Circle::where('level', $level)->firstOrFail(),
            'tables' => $this->tables->line($level),
            'totals' => $this->tables->totals(),
        ]);
    }
}
