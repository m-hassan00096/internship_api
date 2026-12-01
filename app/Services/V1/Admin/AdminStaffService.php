<?php

namespace App\Services\V1\Admin;

use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Http\Resources\V1\Admin\AdminRoleResource;
use App\Http\Resources\V1\Admin\AdminStaffResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AdminStaffService
{
    private const ADMIN_ROLES = [
        'Super Admin',
        'Commercial Admin',
        'Operations Admin',
        'CMS Admin',
        'Moderator',
    ];

    /**
     * Get paginated admin staff members with roles, filters, and roles matrix.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getStaffList(array $filters = []): array
    {
        setPermissionsTeamId(1);

        $query = User::query()
            ->where('role', UserScope::ADMIN)
            ->whereHas('roles', function (Builder $q): void {
                $q->whereIn('roles.name', self::ADMIN_ROLES);
            })
            ->with(['roles.permissions']);

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['role']) && $filters['role'] !== 'all') {
            $roleIdentifier = $filters['role'];
            $query->whereHas('roles', function (Builder $q) use ($roleIdentifier): void {
                if (is_numeric($roleIdentifier)) {
                    $q->where('roles.id', (int) $roleIdentifier);
                } else {
                    $q->where('roles.name', (string) $roleIdentifier);
                }
            });
        }

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== 'all') {
            $status = (string) $filters['status'];
            if ($status === 'active' || $status === (string) UserActive::ACTIVE->value) {
                $query->where('user_active', UserActive::ACTIVE);
            } elseif ($status === 'blocked' || $status === (string) UserActive::BLOCKED->value) {
                $query->where('user_active', UserActive::BLOCKED);
            } elseif ($status === 'inactive' || $status === (string) UserActive::INACTIVE->value) {
                $query->whereIn('user_active', [UserActive::INACTIVE, UserActive::PENDING_PASSWORD]);
            }
        }

        match ($filters['sortBy'] ?? 'default') {
            'latest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            'oldest' => $query->orderBy('created_at', 'asc')->orderBy('id', 'asc'),
            'name_asc' => $query->orderBy('name', 'asc'),
            'name_desc' => $query->orderBy('name', 'desc'),
            'last_login_desc' => $query->orderByRaw('last_login_at IS NULL, last_login_at DESC'),
            'last_login_asc' => $query->orderByRaw('last_login_at IS NULL, last_login_at ASC'),
            default => $query->orderByRaw("CASE WHEN EXISTS (SELECT 1 FROM model_has_roles JOIN roles ON roles.id = model_has_roles.role_id WHERE model_has_roles.model_id = users.id AND roles.name = 'Super Admin') THEN 0 ELSE 1 END")->orderBy('id', 'asc'),
        };

        $perPage = (int) ($filters['perPage'] ?? 10);
        $paginator = $query->paginate($perPage);

        $rolesMatrix = $this->getRolesMatrix();

        return [
            'items' => AdminStaffResource::collection($paginator->items()),
            'pagination' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'rolesMatrix' => AdminRoleResource::collection($rolesMatrix),
        ];
    }

    /**
     * Get available admin roles with descriptions and permissions.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRoles(): array
    {
        return $this->getRolesMatrix();
    }

    /**
     * Get specific staff member details.
     */
    public function getStaffMember(int|string $id): User
    {
        setPermissionsTeamId(1);

        $user = User::where('role', UserScope::ADMIN)
            ->with(['roles.permissions'])
            ->find($id);

        if (! $user) {
            throw new NotFoundHttpException(__('admin/staff.errors.not_found'));
        }

        return $user;
    }

    /**
     * Create a new admin staff member.
     *
     * @param  array<string, mixed>  $data
     */
    public function createStaffMember(array $data): User
    {
        setPermissionsTeamId(1);

        $status = $this->resolveStatus($data['userActive'] ?? 'active');

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'phone' => $data['phone'] ?? null,
            'role' => UserScope::ADMIN,
            'user_active' => $status,
            'email_verified_at' => now(),
        ]);

        $roleIdentifier = $data['role'];
        $role = is_numeric($roleIdentifier)
            ? Role::findById((int) $roleIdentifier, 'web')
            : Role::findByName((string) $roleIdentifier, 'web');

        $user->syncRoles([$role]);

        return $user->load(['roles.permissions']);
    }

    /**
     * Update an existing admin staff member.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateStaffMember(int|string $id, array $data, User $currentUser): User
    {
        setPermissionsTeamId(1);

        $user = User::where('role', UserScope::ADMIN)->find($id);

        if (! $user) {
            throw new NotFoundHttpException(__('admin/staff.errors.not_found'));
        }

        if (isset($data['userActive'])) {
            $newStatus = $this->resolveStatus($data['userActive']);

            // Prevent self-blocking
            if ($user->id === $currentUser->id && $newStatus === UserActive::BLOCKED) {
                throw ValidationException::withMessages([
                    'userActive' => __('admin/staff.errors.cannot_block_self'),
                ]);
            }

            $user->user_active = $newStatus;
        }

        if (! empty($data['name'])) {
            $user->name = $data['name'];
        }

        if (! empty($data['email'])) {
            $user->email = $data['email'];
        }

        if (array_key_exists('phone', $data)) {
            $user->phone = $data['phone'];
        }

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        if (! empty($data['role'])) {
            $roleIdentifier = $data['role'];
            $newRole = is_numeric($roleIdentifier)
                ? Role::findById((int) $roleIdentifier, 'web')
                : Role::findByName((string) $roleIdentifier, 'web');

            // Prevent removing Super Admin if they are the only Super Admin
            if ($user->hasRole('Super Admin') && $newRole->name !== 'Super Admin') {
                $superAdminsCount = User::where('role', UserScope::ADMIN)
                    ->whereHas('roles', fn ($q) => $q->where('roles.name', 'Super Admin'))
                    ->count();

                if ($superAdminsCount <= 1) {
                    throw ValidationException::withMessages([
                        'role' => __('admin/staff.errors.cannot_change_last_super_admin'),
                    ]);
                }
            }

            $user->syncRoles([$newRole]);
        }

        return $user->fresh(['roles.permissions']);
    }

    /**
     * Delete or deactivate an admin staff member.
     */
    public function deleteStaffMember(int|string $id, User $currentUser): void
    {
        setPermissionsTeamId(1);

        $user = User::where('role', UserScope::ADMIN)->find($id);

        if (! $user) {
            throw new NotFoundHttpException(__('admin/staff.errors.not_found'));
        }

        if ($user->id === $currentUser->id) {
            throw ValidationException::withMessages([
                'user' => __('admin/staff.errors.cannot_delete_self'),
            ]);
        }

        if ($user->hasRole('Super Admin')) {
            $superAdminsCount = User::where('role', UserScope::ADMIN)
                ->whereHas('roles', fn ($q) => $q->where('roles.name', 'Super Admin'))
                ->count();

            if ($superAdminsCount <= 1) {
                throw ValidationException::withMessages([
                    'user' => __('admin/staff.errors.cannot_delete_last_super_admin'),
                ]);
            }
        }

        // Deactivate first or delete
        $user->roles()->detach();
        $user->delete();
    }

    /**
     * Get the roles matrix with members count and descriptions.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getRolesMatrix(): array
    {
        setPermissionsTeamId(1);

        $matrix = [];
        $roles = Role::where('guard_name', 'web')
            ->whereIn('name', self::ADMIN_ROLES)
            ->get();

        foreach ($roles as $role) {
            $count = User::where('role', UserScope::ADMIN)
                ->whereHas('roles', function (Builder $q) use ($role): void {
                    $q->where('roles.id', $role->id);
                })
                ->count();

            $matrix[] = [
                'name' => $role->name,
                'label' => __('admin/staff.roles.'.$role->name.'.label'),
                'description' => __('admin/staff.roles.'.$role->name.'.description'),
                'membersCount' => $count,
            ];
        }

        return $matrix;
    }

    /**
     * Resolve string or int to UserActive enum.
     */
    private function resolveStatus(string|int $status): UserActive
    {
        if (is_numeric($status)) {
            return UserActive::tryFrom((int) $status) ?? UserActive::ACTIVE;
        }

        return match (strtolower((string) $status)) {
            'blocked' => UserActive::BLOCKED,
            'inactive' => UserActive::INACTIVE,
            default => UserActive::ACTIVE,
        };
    }
}
