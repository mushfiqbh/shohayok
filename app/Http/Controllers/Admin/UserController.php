<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * List users with search, filters and pagination.
     */
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(UserRole::class)],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
        ]);

        $users = User::query()
            ->when($validated['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($validated['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when($validated['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'division' => $user->division,
                'district' => $user->district,
                'role' => $user->role->value,
                'status' => $user->status->value,
                'last_login_at' => $user->last_login_at?->diffForHumans(),
            ]);

        return Inertia::render('admin/users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $validated['search'] ?? '',
                'role' => $validated['role'] ?? '',
                'status' => $validated['status'] ?? '',
            ],
            'roles' => array_map(fn (UserRole $role) => ['value' => $role->value, 'label' => $role->label()], UserRole::cases()),
            'statuses' => array_map(fn (UserStatus $status) => $status->value, UserStatus::cases()),
            'currentUserId' => $request->user()->id,
        ]);
    }

    /**
     * Change a user's role.
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        $newRole = UserRole::from($validated['role']);

        if ($newRole !== UserRole::Admin && $user->isAdmin()) {
            $this->guardAdminRemoval($request, $user, 'demote');
        }

        $user->forceFill(['role' => $newRole])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role updated.')]);

        return back();
    }

    /**
     * Suspend or reactivate a user.
     */
    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(UserStatus::class)],
        ]);

        $newStatus = UserStatus::from($validated['status']);

        if ($newStatus === UserStatus::Suspended && $user->isAdmin()) {
            $this->guardAdminRemoval($request, $user, 'suspend');
        }

        $user->forceFill(['status' => $newStatus])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => $newStatus === UserStatus::Suspended ? __('User suspended.') : __('User reactivated.')]);

        return back();
    }

    /**
     * Admins cannot demote or suspend themselves, and the last active admin
     * cannot be removed.
     */
    private function guardAdminRemoval(Request $request, User $user, string $action): void
    {
        if ($request->user()->is($user)) {
            throw ValidationException::withMessages([
                'role' => "You cannot {$action} your own account.",
            ]);
        }

        $otherActiveAdmins = User::query()
            ->where('role', UserRole::Admin)
            ->where('status', UserStatus::Active)
            ->whereKeyNot($user->getKey())
            ->count();

        if ($otherActiveAdmins === 0) {
            throw ValidationException::withMessages([
                'role' => 'The last active admin cannot be removed.',
            ]);
        }
    }
}
