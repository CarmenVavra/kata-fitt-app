<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $users) {}

    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $role = $request->role();

        $this->users->changeRole($actor, $user, $role);

        return redirect()->route('admin.index')->with('status', "{$user->full_name} ist jetzt {$role->label()}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $name = $user->full_name;

        $this->users->delete($actor, $user);

        return redirect()->route('admin.index')->with('status', "Das Konto von {$name} wurde gelöscht.");
    }
}
