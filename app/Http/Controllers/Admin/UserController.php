<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserIndexRequest;
use App\Models\User;
use App\Services\Admin\UserManagementService;
use App\Services\Wallet\FundFlowService;
use Illuminate\View\View;

/**
 * Members are read only for the admin (client 2026-12-06): the list and "View" only, no changes.
 */
class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $users)
    {
    }

    public function index(UserIndexRequest $request, FundFlowService $funds): View
    {
        $filters = $request->validated();
        $users = $this->users->paginate($filters);

        return view('admin.users.index', [
            'users' => $users,
            'totals' => $funds->memberTotals($users->pluck('id')->all()),
            'filters' => $filters,
            'roles' => UserRole::options(),
        ]);
    }
}
