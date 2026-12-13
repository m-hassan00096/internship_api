<?php

namespace Database\Seeders;

use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Define permissions with scopes
        // Admin permissions
        $adminPermissions = [
            'view users',
            'create users',
            'update users',
            'delete users',
            'manage users',
            'view reports',
            'view settings',
            'manage settings',
            'view vendor registrations',
            'manage vendor registrations',
            'update vendor registration status',
            'approve vendor registrations',
            'reject vendor registrations',
            'view showrooms',
            'manage showrooms',
            'update showrooms',
            'manage showroom contracts',
            'manage showroom verifications',
            'toggle showroom status',
            'delete showrooms',
            'view app users',
            'manage app users',
            'view categories and tags',
            'manage categories and tags',
            'view products',
            'manage products',
            'view orders',
            'view profile',
            'view packages',
            'manage packages',
            'view reviews',
            'manage reviews',
            'view promotions',
            'approve promotions',
            'manage promotion pricing',
            'manage promotions',
            'view cms',
            'manage cms',
            'view admin users',
            'manage admin users',
            'view audit logs',
        ];

        foreach ($adminPermissions as $permission) {
            Permission::findOrCreate($permission, 'web', UserScope::ADMIN);
        }

        // Vendor permissions
        $vendorPermissions = [
            'view orders',
            'create orders',
            'update orders',
            'view profile',
            'update profile',
            'manage products',
            'manage staff',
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
        ];

        foreach ($vendorPermissions as $permission) {
            Permission::findOrCreate($permission, 'web', UserScope::VENDOR);
        }

        foreach (['view profile', 'update profile'] as $permission) {
            Permission::findOrCreate($permission, 'web', UserScope::CLIENT);
        }

        // Refresh the cache explicitly because DatabaseSeeder disables model events.
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 3. Create global roles and assign permissions
        setPermissionsTeamId(null);

        // Super Admin (Admin Portal)
        $superAdminRole = Role::findOrCreate('Super Admin', 'web');
        $superAdminRole->syncPermissions(Permission::forAdmin()->where('guard_name', 'web')->get());

        // Commercial Admin
        $commercialAdminRole = Role::findOrCreate('Commercial Admin', 'web');
        $commercialAdminRole->syncPermissions(Permission::forNames([
            'view vendor registrations',
            'manage vendor registrations',
            'view showrooms',
            'update showrooms',
            'manage showroom contracts',
            'view app users',
            'view categories and tags',
            'manage categories and tags',
            'view reviews',
            'view promotions',
            'approve promotions',
            'manage promotion pricing',
            'view cms',
            'view reports',
            'view admin users',
            'view audit logs',
        ], UserScope::ADMIN));

        // Operations Admin
        $operationsAdminRole = Role::findOrCreate('Operations Admin', 'web');
        $operationsAdminRole->syncPermissions(Permission::forNames([
            'view reports',
            'view vendor registrations',
            'update vendor registration status',
            'approve vendor registrations',
            'reject vendor registrations',
            'view showrooms',
            'manage showrooms',
        ], UserScope::ADMIN));

        // CMS Admin
        $cmsAdminRole = Role::findOrCreate('CMS Admin', 'web');
        $cmsAdminRole->syncPermissions(Permission::forNames([
            'view cms',
            'manage cms',
        ], UserScope::ADMIN));

        // Moderator
        $moderatorRole = Role::findOrCreate('Moderator', 'web');
        $moderatorRole->syncPermissions(Permission::forNames([
            'view reviews',
            'manage reviews',
        ], UserScope::ADMIN));

        // Advertiser
        $advertiserRole = Role::findOrCreate('Advertiser', 'web');
        $advertiserRole->syncPermissions(Permission::forNames([
            'view promotions',
            'manage promotions',
        ], UserScope::ADMIN));

        // Admin Support (Admin Staff - backwards compatibility)
        $adminSupportRole = Role::findOrCreate('Admin Support', 'web');
        $adminSupportRole->syncPermissions(Permission::forNames([
            'view users',
            'view reports',
            'view orders',
            'view profile',
            'view vendor registrations',
        ], UserScope::ADMIN));

        // 4. Seed Figma 8 admin staff members
        $admin1 = User::firstOrCreate(
            ['email' => 'admin@baytfolio.com'],
            [
                'name' => 'عبد الرحمن الشهري',
                'phone' => '01011111111',
                'password' => 'password123',
                'role' => UserScope::ADMIN,
                'manager_id' => null,
                'user_active' => UserActive::ACTIVE,
                'last_login_at' => '2026-02-26 10:45:00',
            ]
        );
        setPermissionsTeamId(1);
        $admin1->syncRoles([$superAdminRole]);

        $figmaStaff = [
            [
                'name' => 'محمد أحمد',
                'email' => 'commercial@baytfolio.com',
                'phone' => '01012345601',
                'role' => $commercialAdminRole,
                'status' => UserActive::ACTIVE,
                'last_login_at' => '2026-02-26 09:30:00',
            ],
            [
                'name' => 'سارة الشمعي',
                'email' => 'operations@baytfolio.com',
                'phone' => '01012345602',
                'role' => $operationsAdminRole,
                'status' => UserActive::ACTIVE,
                'last_login_at' => '2026-02-07 21:45:00',
            ],
            [
                'name' => 'عمر الفاروق',
                'email' => 'cms@baytfolio.com',
                'phone' => '01012345603',
                'role' => $cmsAdminRole,
                'status' => UserActive::ACTIVE,
                'last_login_at' => '2026-02-20 16:12:00',
            ],
            [
                'name' => 'ياسمين الشريف',
                'email' => 'moderation@baytfolio.com',
                'phone' => '01012345604',
                'role' => $moderatorRole,
                'status' => UserActive::ACTIVE,
                'last_login_at' => '2026-02-18 11:35:00',
            ],
            [
                'name' => 'خالد العتيبي',
                'email' => 'vendor.ops@baytfolio.com',
                'phone' => '01012345605',
                'role' => $commercialAdminRole,
                'status' => UserActive::ACTIVE,
                'last_login_at' => '2026-02-26 16:20:00',
            ],
            [
                'name' => 'طارق محمود',
                'email' => 'content.mod@baytfolio.com',
                'phone' => '01012345606',
                'role' => $moderatorRole,
                'status' => UserActive::BLOCKED,
                'last_login_at' => '2026-02-25 13:25:00',
            ],
            [
                'name' => 'نورهان علي',
                'email' => 'support.ops@baytfolio.com',
                'phone' => '01012345607',
                'role' => $operationsAdminRole,
                'status' => UserActive::BLOCKED,
                'last_login_at' => '2026-01-14 11:20:00',
            ],
        ];

        foreach ($figmaStaff as $staffData) {
            $staffUser = User::firstOrCreate(
                ['email' => $staffData['email']],
                [
                    'name' => $staffData['name'],
                    'phone' => $staffData['phone'],
                    'password' => 'password123',
                    'role' => UserScope::ADMIN,
                    'manager_id' => $admin1->id,
                    'user_active' => $staffData['status'],
                    'last_login_at' => $staffData['last_login_at'],
                ]
            );
            $staffUser->syncRoles([$staffData['role']]);
        }

        // 5. Seed Vendor 1 and staff with team roles
        $vendor1 = User::firstOrCreate(
            ['email' => 'vendor1@example.com'],
            [
                'phone' => '01033333331',
                'password' => 'password123',
                'role' => UserScope::VENDOR,
                'manager_id' => null,
                'user_active' => UserActive::ACTIVE,
            ]
        );

        setPermissionsTeamId($vendor1->id);

        $vendor1OwnerRole = Role::findOrCreate('Owner', 'web');
        $vendor1OwnerRole->syncPermissions(Permission::forVendor()->where('guard_name', 'web')->get());
        $vendor1->syncRoles([$vendor1OwnerRole]);

        $vendor1ManagerRole = Role::findOrCreate('Manager', 'web');
        $vendor1ManagerRole->syncPermissions(Permission::forNames([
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
        ], UserScope::VENDOR));

        $vendor1ContentRole = Role::findOrCreate('Content Editor', 'web');
        $vendor1ContentRole->syncPermissions(Permission::forNames([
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
        ], UserScope::VENDOR));

        $vendor1ModeratorRole = Role::findOrCreate('Review Moderator', 'web');
        $vendor1ModeratorRole->syncPermissions(Permission::forNames([
            'vendor.reviews.view',
            'vendor.reviews.reply',
            'vendor.reviews.update_reply',
        ], UserScope::VENDOR));

        $cashier1 = User::firstOrCreate(
            ['email' => 'cashier1@example.com'],
            [
                'name' => 'سارة محمد',
                'phone' => '01033333332',
                'password' => 'password123',
                'role' => UserScope::VENDOR,
                'manager_id' => $vendor1->id,
                'user_active' => UserActive::ACTIVE,
            ]
        );
        $cashier1->update(['manager_id' => $vendor1->id]);
        $cashier1->syncRoles([$vendor1ManagerRole]);

        // 7. Seed Vendor 2 and staff with team roles
        $vendor2 = User::firstOrCreate(
            ['email' => 'vendor2@example.com'],
            [
                'phone' => '01044444441',
                'password' => 'password123',
                'role' => UserScope::VENDOR,
                'manager_id' => null,
                'user_active' => UserActive::ACTIVE,
            ]
        );

        setPermissionsTeamId($vendor2->id);

        $vendor2OwnerRole = Role::findOrCreate('Owner', 'web');
        $vendor2OwnerRole->syncPermissions(Permission::forNames([
            'view orders',
            'create orders',
            'update orders',
            'manage products',
            'manage staff',
            'view profile',
            'update profile',
        ], UserScope::VENDOR));
        $vendor2->syncRoles([$vendor2OwnerRole]);

        $vendor2CashierRole = Role::findOrCreate('Cashier', 'web');
        $vendor2CashierRole->syncPermissions(Permission::forNames([
            'view orders',
            'create orders',
            'update orders',
            'view profile',
            'update profile',
        ], UserScope::VENDOR));

        $cashier2 = User::firstOrCreate(
            ['email' => 'cashier2@example.com'],
            [
                'phone' => '01044444442',
                'password' => 'password123',
                'role' => UserScope::VENDOR,
                'manager_id' => $vendor2->id,
                'user_active' => UserActive::ACTIVE,
            ]
        );
        $cashier2->update(['manager_id' => $vendor2->id]);
        $cashier2->syncRoles([$vendor2CashierRole]);

        // 8. Seed Client
        $client = User::firstOrCreate(
            ['email' => 'client@example.com'],
            [
                'phone' => '01000000001',
                'password' => 'password123',
                'role' => UserScope::CLIENT,
                'manager_id' => null,
                'user_active' => UserActive::ACTIVE,
            ]
        );
        $client->update(['user_active' => UserActive::ACTIVE]);
        setPermissionsTeamId(1);
        $client->syncPermissions(Permission::forNames([
            'view profile',
            'update profile',
        ], UserScope::CLIENT));

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
