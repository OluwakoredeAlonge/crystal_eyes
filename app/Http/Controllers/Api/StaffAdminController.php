<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The owner's staff list: add people, change their role or details, switch accounts off and on, and reset passwords.
 * Accounts are switched off rather than deleted so that everything they ever recorded still shows who did it.
 * A new or reset account gets a one-time temporary password that the person must replace when they sign in.
 */
class StaffAdminController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'staff' => User::orderByDesc('is_owner')->orderByDesc('is_active')->orderBy('name')->get()->map(fn (User $u) => $this->present($u)),
            'roles' => collect(User::ROLES)->map(fn ($r) => ['value' => $r, 'label' => self::ROLE_LABELS[$r]])->values(),
            'groups' => User::permissionCatalog(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $d = $this->validated($request);
        $temp = $this->temporaryPassword();

        $user = new User(['name' => $d['name'], 'email' => $d['email'], 'role' => $d['role'], 'title' => $d['title'] ?? null, 'password' => $temp]);
        $user->forceFill(['is_active' => true, 'must_change_password' => true, 'email_verified_at' => now()])->save();
        $user->grantOnly($d['permissions'] ?? []);
        Audit::log('staff.created', $user, ['role' => $user->role]);

        return response()->json(['user' => $this->present($user->fresh()), 'temporaryPassword' => $temp], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $d = $this->validated($request, $user);

        if ($user->isOwner()) {
            abort_if($d['role'] !== $user->role || ($d['is_active'] ?? true) === false, 422, 'The owner account cannot change role or be switched off.');
        }

        $user->fill(['name' => $d['name'], 'email' => $d['email'], 'role' => $d['role'], 'title' => $d['title'] ?? null]);
        if (! $user->isOwner()) {
            $user->forceFill(['is_active' => $d['is_active'] ?? $user->is_active]);
        }
        $user->save();
        if (array_key_exists('permissions', $d) && ! $user->hasFullAccess()) {
            $user->grantOnly($d['permissions']);
        }
        if (! $user->is_active) {
            $this->endSessions($user);
        }
        Audit::log('staff.updated', $user, ['role' => $user->role, 'active' => $user->is_active]);

        return response()->json(['user' => $this->present($user->fresh())]);
    }

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        abort_if($user->is($request->user()), 422, 'Change your own password from My profile.');

        $temp = $this->temporaryPassword();
        $user->forceFill(['password' => $temp, 'must_change_password' => true, 'remember_token' => Str::random(60)])->save();
        $this->endSessions($user);
        Audit::log('staff.password_reset', $user);

        return response()->json(['user' => $this->present($user->fresh()), 'temporaryPassword' => $temp]);
    }

    private const ROLE_LABELS = ['nurse' => 'Nurse', 'doctor' => 'Doctor', 'frontdesk' => 'Front desk', 'admin' => 'Clinic manager (no clinical access)'];

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(User::ROLES)],
            'title' => ['nullable', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(User::PERMISSIONS))],
        ]);
    }

    private function present(User $u): array
    {
        return [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'title' => $u->title,
            'isOwner' => $u->isOwner(), 'isActive' => $u->is_active, 'mustChangePassword' => $u->must_change_password,
            'fullAccess' => $u->hasFullAccess(),
            'permissions' => array_values(array_intersect(array_keys(User::PERMISSIONS), (array) $u->permissions)),
        ];
    }

    /** Readable one-time password, e.g. "Kd7m-Qx3p-Tz8w" (no look-alike characters). */
    private function temporaryPassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $chars = '';
        for ($i = 0; $i < 12; $i++) {
            $chars .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return implode('-', str_split($chars, 4));
    }

    /** Sign the person out everywhere (only possible where sessions are kept in the database). */
    private function endSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
