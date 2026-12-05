<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserIndexRequest;
use App\Models\User;
use App\Services\Admin\UserManagementService;
use App\Services\Wallet\FundFlowService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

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

    public function updateStatus(User $user): RedirectResponse
    {
        Gate::authorize('updateStatus', $user);

        $user = $this->users->toggleStatus($user);

        $message = $user->is_active
            ? __(':name has been activated.', ['name' => $user->name])
            : __(':name has been deactivated.', ['name' => $user->name]);

        return back()->with('success', $message);
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        try {
            $this->users->delete($user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());   // activated again in the meantime
        }

        return back()->with('success', __(':name has been deleted.', ['name' => $user->name]));
    }
}
