<?php

namespace App\Services\V1\Vendor;

use App\Enums\UserScope;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class VendorRolePermissionService
{
    public const PROTECTED_ROLE = 'Owner';

    /**
     * @var array<string, array{id: int, permissions: array<int, string>}>
     */
    public const MODULE_PERMISSIONS = [
        'showroom_profile' => [
            'id' => 1,
            'permissions' => [
                'vendor.showroom.view',
                'vendor.showroom.update',
            ],
        ],
        'rooms' => [
            'id' => 2,
            'permissions' => [
                'vendor.rooms.view',
                'vendor.rooms.create',
                'vendor.rooms.update',
                'vendor.rooms.media',
                'vendor.rooms.delete',
            ],
        ],
        'packages' => [
            'id' => 3,
            'permissions' => [
                'vendor.packages.view',
                'vendor.packages.create',
                'vendor.packages.update',
                'vendor.packages.media',
                'vendor.packages.delete',
            ],
        ],
        'reviews' => [
            'id' => 4,
            'permissions' => [
                'vendor.reviews.view',
                'vendor.reviews.reply',
                'vendor.reviews.update_reply',
            ],
        ],
        'promotions' => [
            'id' => 5,
            'permissions' => [
                'vendor.promotions.create',
                'vendor.promotions.view',
            ],
        ],
        'team_and_roles' => [
            'id' => 6,
            'permissions' => [
                'vendor.team.view',
                'vendor.team.invite',
                'vendor.team.manage',
            ],
        ],
        'contract' => [
            'id' => 7,
            'permissions' => [
                'vendor.contract.view',
            ],
        ],
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private const DEFAULT_ROLE_PERMISSIONS = [
        'Owner' => [
            'vendor.showroom.view',
            'vendor.showroom.update',
            'vendor.rooms.view',
            'vendor.rooms.create',
            'vendor.rooms.update',
            'vendor.rooms.media',
            'vendor.rooms.delete',
            'vendor.packages.view',
            'vendor.packages.create',
            'vendor.packages.update',
            'vendor.packages.media',
            'vendor.packages.delete',
            'vendor.reviews.view',
            'vendor.reviews.reply',
            'vendor.reviews.update_reply',
            'vendor.promotions.create',
            'vendor.promotions.view',
            'vendor.team.view',
            'vendor.team.invite',
            'vendor.team.manage',
            'vendor.contract.view',
        ],
        'Manager' => [
            'vendor.showroom.view',
            'vendor.showroom.update',
            'vendor.rooms.view',
            'vendor.rooms.create',
            'vendor.rooms.update',
            'vendor.rooms.media',
            'vendor.rooms.delete',
            'vendor.packages.view',
            'vendor.packages.create',
            'vendor.packages.update',
            'vendor.packages.media',
            'vendor.packages.delete',
            'vendor.reviews.view',
            'vendor.reviews.reply',
            'vendor.reviews.update_reply',
            'vendor.promotions.create',
            'vendor.promotions.view',
            'vendor.team.view',
        ],
        'Content Editor' => [
            'vendor.showroom.view',
            'vendor.showroom.update',
            'vendor.rooms.view',
            'vendor.rooms.create',
            'vendor.rooms.update',
            'vendor.rooms.media',
            'vendor.packages.view',
            'vendor.packages.create',
            'vendor.packages.update',
            'vendor.packages.media',
        ],
        'Review Moderator' => [
            'vendor.reviews.view',
            'vendor.reviews.reply',
            'vendor.reviews.update_reply',
        ],
    ];

    /**
     * All vendor permission keys across the 7 modules.
     *
     * @return array<int, string>
     */
    public static function allModulePermissionKeys(): array
    {
        return array_merge(...array_column(self::MODULE_PERMISSIONS, 'permissions'));
    }

    /**
     * Ensure all 7 module permissions and the 4 default roles exist for the showroom team.
     */
    public function ensureDefaultTeamRoles(int $ownerId): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::allModulePermissionKeys() as $permName) {
            Permission::findOrCreate($permName, 'web', UserScope::VENDOR);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $previousTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId($ownerId);

            foreach (self::DEFAULT_ROLE_PERMISSIONS as $roleName => $perms) {
                $role = Role::where('guard_name', 'web')
                    ->where('team_id', $ownerId)
                    ->where('name', $roleName)
                    ->first();

                if (! $role) {
                    $role = Role::create([
                        'name' => $roleName,
                        'guard_name' => 'web',
                        'team_id' => $ownerId,
                    ]);
                    $role->syncPermissions(Permission::forNames($perms, UserScope::VENDOR));
                } elseif ($roleName === self::PROTECTED_ROLE && $role->permissions()->count() === 0) {
                    $role->syncPermissions(Permission::forNames($perms, UserScope::VENDOR));
                }
            }
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    /**
     * List all roles belonging to the vendor's showroom team.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listRoles(User $user): array
    {
        $ownerId = $this->resolveOwnerId($user);
        $this->ensureDefaultTeamRoles($ownerId);

        $previousTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId($ownerId);

            $roles = Role::where('guard_name', 'web')
                ->where('team_id', $ownerId)
                ->with('permissions')
                ->get()
                ->sortBy(function (Role $role): string {
                    $order = array_search($role->name, array_keys(self::DEFAULT_ROLE_PERMISSIONS), true);

                    return ($order !== false ? sprintf('%02d', $order) : '99').'_'.$role->id;
                })
                ->values();

            $result = [];
            foreach ($roles as $role) {
                $result[] = $this->formatRole($role, $ownerId);
            }

            return $result;
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    /**
     * Return all available vendor permission modules for role creation/editing UI.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAvailableModules(): array
    {
        return $this->buildModulesMatrix([]);
    }

    /**
     * Create a new custom role for the showroom team.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createRole(User $user, array $data): array
    {
        $ownerId = $this->resolveOwnerId($user);
        $this->ensureDefaultTeamRoles($ownerId);

        $name = trim((string) $data['name']);
        $previousTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId($ownerId);

            $exists = Role::where('guard_name', 'web')
                ->where('team_id', $ownerId)
                ->where('name', $name)
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'name' => __('vendor/team.errors.role_already_exists'),
                ]);
            }

            $role = Role::create([
                'name' => $name,
                'description' => $data['description'] ?? null,
                'guard_name' => 'web',
                'team_id' => $ownerId,
            ]);

            $role->syncPermissions(Permission::forNames($data['permissions'] ?? [], UserScope::VENDOR));

            return $this->formatRole($role->load('permissions'), $ownerId);
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    /**
     * Update a showroom role's name, description, or permissions.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateRole(User $user, int|string $roleIdentifier, array $data): array
    {
        $ownerId = $this->resolveOwnerId($user);
        $this->ensureDefaultTeamRoles($ownerId);

        $previousTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId($ownerId);
            $role = $this->findTeamRole($ownerId, $roleIdentifier);

            if ($role->name === self::PROTECTED_ROLE) {
                throw ValidationException::withMessages([
                    'role' => __('vendor/team.errors.cannot_modify_owner_role'),
                ]);
            }

            if (array_key_exists('name', $data)) {
                $newName = trim((string) $data['name']);
                $duplicate = Role::where('guard_name', 'web')
                    ->where('team_id', $ownerId)
                    ->where('name', $newName)
                    ->where('id', '!=', $role->id)
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'name' => __('vendor/team.errors.role_already_exists'),
                    ]);
                }

                $role->name = $newName;
            }

            if (array_key_exists('description', $data)) {
                $role->description = $data['description'];
            }

            $role->save();

            if (array_key_exists('permissions', $data)) {
                $role->syncPermissions(Permission::forNames($data['permissions'] ?? [], UserScope::VENDOR));
            }

            return $this->formatRole($role->fresh('permissions'), $ownerId);
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    /**
     * Delete a custom showroom role if it has no assigned members.
     */
    public function deleteRole(User $user, int|string $roleIdentifier): void
    {
        $ownerId = $this->resolveOwnerId($user);
        $this->ensureDefaultTeamRoles($ownerId);

        $previousTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId($ownerId);
            $role = $this->findTeamRole($ownerId, $roleIdentifier);

            if ($role->name === self::PROTECTED_ROLE) {
                throw ValidationException::withMessages([
                    'role' => __('vendor/team.errors.cannot_delete_owner_role'),
                ]);
            }

            $membersCount = $this->countMembersInRole($ownerId, $role->id);
            if ($membersCount > 0) {
                throw ValidationException::withMessages([
                    'role' => __('vendor/team.errors.role_has_members'),
                ]);
            }

            $role->delete();
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    /**
     * Find a role belonging to the given showroom team by ID or name.
     */
    public function findTeamRole(int $ownerId, int|string $roleIdentifier): Role
    {
        $query = Role::where('guard_name', 'web')->where('team_id', $ownerId);

        $role = is_numeric($roleIdentifier)
            ? (clone $query)->where('id', (int) $roleIdentifier)->first()
            : (clone $query)->where('name', (string) $roleIdentifier)->first();

        if (! $role) {
            throw new NotFoundHttpException(__('vendor/team.errors.role_not_found'));
        }

        return $role;
    }

    /**
     * Resolve the showroom owner ID (used as Spatie team_id).
     */
    public function resolveOwnerId(User $user): int
    {
        return (int) ($user->manager_id ?? $user->id);
    }

    /**
     * Format a role with localized label/description, counts, and 7-module permissions tree.
     *
     * @return array<string, mixed>
     */
    private function formatRole(Role $role, int $ownerId): array
    {
        $allKeys = self::allModulePermissionKeys();
        $assignedKeys = $role->name === self::PROTECTED_ROLE
            ? $allKeys
            : array_values(array_intersect($allKeys, $role->permissions->where('scope', UserScope::VENDOR)->pluck('name')->all()));

        $labelKey = 'vendor/team.default_roles.'.$role->name.'.label';
        $descKey = 'vendor/team.default_roles.'.$role->name.'.description';

        return [
            'id' => $role->id,
            'name' => $role->name,
            'label' => Lang::has($labelKey) ? __($labelKey) : $role->name,
            'description' => $role->description ?: (Lang::has($descKey) ? __($descKey) : null),
            'membersCount' => $this->countMembersInRole($ownerId, $role->id),
            'activePermissionsCount' => count($assignedKeys),
            'totalPermissionsCount' => count($allKeys),
            'isProtected' => $role->name === self::PROTECTED_ROLE ? 1 : 0,
            'grantedPermissions' => $assignedKeys,
            'modules' => $this->buildModulesMatrix($assignedKeys),
            'lastUpdatedAt' => $role->updated_at?->format('Y-m-d h:i A'),
        ];
    }

    /**
     * Build the 7-module permission tree with 1/0 granted flags.
     *
     * @param  array<int, string>  $grantedKeys
     * @return array<int, array<string, mixed>>
     */
    private function buildModulesMatrix(array $grantedKeys): array
    {
        $modules = [];
        foreach (self::MODULE_PERMISSIONS as $moduleKey => $moduleData) {
            $permissionTitles = Lang::get('vendor/team.modules.'.$moduleKey.'.permissions');
            $permissions = [];
            foreach ($moduleData['permissions'] as $permKey) {
                $permissions[] = [
                    'key' => $permKey,
                    'title' => is_array($permissionTitles) ? ($permissionTitles[$permKey] ?? $permKey) : $permKey,
                    'granted' => in_array($permKey, $grantedKeys, true) ? 1 : 0,
                ];
            }

            $modules[] = [
                'id' => $moduleData['id'],
                'key' => $moduleKey,
                'title' => __('vendor/team.modules.'.$moduleKey.'.title'),
                'permissions' => $permissions,
            ];
        }

        return $modules;
    }

    private function countMembersInRole(int $ownerId, int $roleId): int
    {
        return User::where('role', UserScope::VENDOR)
            ->where(function ($q) use ($ownerId): void {
                $q->where('id', $ownerId)
                    ->orWhere('manager_id', $ownerId);
            })
            ->whereHas('roles', fn ($q) => $q->where('roles.id', $roleId))
            ->count();
    }
}
