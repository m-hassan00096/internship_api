<?php

namespace App\Services\V1\Admin;

use App\Enums\UserScope;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AdminRolePermissionService
{
    public const ADMIN_ROLES = [
        'Super Admin',
        'Commercial Admin',
        'Operations Admin',
        'CMS Admin',
        'Moderator',
    ];

    private const SENSITIVE_PERMISSIONS = [
        'toggle showroom status',
        'manage admin users',
    ];

    private const MODULE_PERMISSIONS = [
        'vendor_registrations' => [
            'id' => 1,
            'permissions' => [
                'view vendor registrations',
                'manage vendor registrations',
            ],
        ],
        'showrooms' => [
            'id' => 2,
            'permissions' => [
                'view showrooms',
                'update showrooms',
                'manage showroom contracts',
                'toggle showroom status',
            ],
        ],
        'app_users' => [
            'id' => 3,
            'permissions' => [
                'view app users',
                'manage app users',
            ],
        ],
        'categories_and_tags' => [
            'id' => 4,
            'permissions' => [
                'view categories and tags',
                'manage categories and tags',
            ],
        ],
        'reviews' => [
            'id' => 5,
            'permissions' => [
                'view reviews',
                'manage reviews',
            ],
        ],
        'promotions' => [
            'id' => 6,
            'permissions' => [
                'view promotions',
                'approve promotions',
                'manage promotion pricing',
            ],
        ],
        'cms' => [
            'id' => 7,
            'permissions' => [
                'view cms',
                'manage cms',
            ],
        ],
        'reports' => [
            'id' => 8,
            'permissions' => [
                'view reports',
            ],
        ],
        'admin_users' => [
            'id' => 9,
            'permissions' => [
                'view admin users',
                'manage admin users',
            ],
        ],
        'settings' => [
            'id' => 10,
            'permissions' => [
                'view settings',
                'manage settings',
            ],
        ],
        'audit_logs' => [
            'id' => 11,
            'permissions' => [
                'view audit logs',
            ],
        ],
    ];

    /**
     * Get role permissions structured into 10 modules with granted and sensitive flags.
     *
     * @return array<string, mixed>
     */
    public function getRolePermissions(string|int $roleIdentifier): array
    {
        setPermissionsTeamId(1);

        $role = $this->findRole($roleIdentifier);

        $membersCount = User::where('role', UserScope::ADMIN)
            ->whereHas('roles', fn ($q) => $q->where('roles.id', $role->id))
            ->count();

        $rolePermissions = $role->permissions->where('scope', UserScope::ADMIN)->pluck('name')->all();

        $modules = [];
        foreach (self::MODULE_PERMISSIONS as $moduleKey => $moduleData) {
            $permissionsList = [];
            foreach ($moduleData['permissions'] as $permKey) {
                $isGranted = ($role->name === 'Super Admin') || in_array($permKey, $rolePermissions, true);
                $isSensitive = in_array($permKey, self::SENSITIVE_PERMISSIONS, true);

                $permissionsList[] = [
                    'key' => $permKey,
                    'title' => __('admin/roles.modules.'.$moduleKey.'.permissions.'.$permKey.'.title'),
                    'description' => __('admin/roles.modules.'.$moduleKey.'.permissions.'.$permKey.'.description'),
                    'granted' => $isGranted ? 1 : 0,
                    'isSensitive' => $isSensitive ? 1 : 0,
                ];
            }

            $modules[] = [
                'id' => $moduleData['id'],
                'title' => __('admin/roles.modules.'.$moduleKey.'.title'),
                'permissions' => $permissionsList,
            ];
        }

        return [
            'role' => [
                'name' => $role->name,
                'label' => __('admin/staff.roles.'.$role->name.'.label'),
                'description' => __('admin/staff.roles.'.$role->name.'.description'),
                'membersCount' => $membersCount,
                'lastUpdatedAt' => $role->updated_at?->format('Y-m-d h:i A'),
            ],
            'modules' => $modules,
        ];
    }

    /**
     * Update permissions for a specific role.
     *
     * @param  array<int, string>  $permissions
     * @return array<string, mixed>
     */
    public function updateRolePermissions(string|int $roleIdentifier, array $permissions): array
    {
        setPermissionsTeamId(1);

        $role = $this->findRole($roleIdentifier);

        if ($role->name === 'Super Admin') {
            throw ValidationException::withMessages([
                'role' => __('admin/roles.errors.cannot_modify_super_admin'),
            ]);
        }

        $role->syncPermissions(Permission::forNames($permissions, UserScope::ADMIN));

        return $this->getRolePermissions($role->id);
    }

    /**
     * Find an admin role by ID or Name.
     */
    private function findRole(string|int $roleIdentifier): Role
    {
        setPermissionsTeamId(1);

        if ($roleIdentifier === 'Operations') {
            $roleIdentifier = 'Operations Admin';
        }

        $role = is_numeric($roleIdentifier)
            ? Role::where('guard_name', 'web')->where('id', (int) $roleIdentifier)->first()
            : Role::where('guard_name', 'web')->where('name', (string) $roleIdentifier)->first();

        if (! $role || ! in_array($role->name, self::ADMIN_ROLES, true)) {
            throw new NotFoundHttpException(__('admin/roles.errors.not_found'));
        }

        return $role;
    }
}
