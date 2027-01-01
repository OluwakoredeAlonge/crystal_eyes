<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The owner decides, person by person, what each staff member may do. Administrators themselves cannot be limited. */
class PermissionController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'groups' => User::permissionCatalog(),
            'staff' => User::where('role', '!=', User::ROLE_ADMIN)->where('is_owner', false)->where('is_active', true)->orderBy('name')->get()->map(fn (User $u) => [
                'id' => $u->id, 'name' => $u->name, 'role' => $u->role, 'title' => $u->title,
                'permissions' => array_values(array_intersect(array_keys(User::PERMISSIONS), (array) $u->permissions)),
            ]),
            'admins' => User::where('role', User::ROLE_ADMIN)->orderBy('name')->get(['id', 'name', 'title']),
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        abort_if($user->hasFullAccess(), 422, 'The owner and administrators always have every permission.');
        $d = $request->validate(['permissions' => ['present', 'array'], 'permissions.*' => ['string', 'in:'.implode(',', array_keys(User::PERMISSIONS))]]);

        $before = (array) $user->permissions;
        $user->grantOnly($d['permissions']);
        Audit::log('permissions.updated', $user, ['added' => array_values(array_diff($user->permissions, $before)), 'removed' => array_values(array_diff($before, $user->permissions))]);

        return response()->json(['permissions' => $user->permissions]);
    }
}
