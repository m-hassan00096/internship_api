<?php

namespace Tests\Feature;

use App\Enums\UserScope;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ScopedPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        setPermissionsTeamId(null);

        parent::tearDown();
    }

    public function test_names_are_unique_per_guard_and_user_scope(): void
    {
        $ids = [];

        foreach (UserScope::cases() as $scope) {
            $permission = Permission::findOrCreate('shared action', 'web', $scope);
            $ids[] = $permission->id;

            $this->assertSame($scope, $permission->scope);
            $this->assertSame($permission->id, Permission::findOrCreate('shared action', 'web', $scope)->id);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (UserScope::cases() as $scope) {
            $this->assertSame($scope, Permission::findByName('shared action', 'web', $scope)->scope);
        }

        $this->assertCount(3, array_unique($ids));
        $this->assertDatabaseCount('permissions', 3);

        $this->expectException(UniqueConstraintViolationException::class);

        Permission::query()->create([
            'name' => 'shared action',
            'guard_name' => 'web',
            'scope' => UserScope::ADMIN,
        ]);
    }

    public function test_ambiguous_unscoped_permission_lookup_fails_closed(): void
    {
        Permission::findOrCreate('shared action', 'web', UserScope::ADMIN);
        Permission::findOrCreate('shared action', 'web', UserScope::VENDOR);

        $this->expectException(PermissionDoesNotExist::class);

        Permission::findByName('shared action', 'web');
    }

    public function test_permissions_are_isolated_by_scope_even_with_incorrect_legacy_assignments(): void
    {
        $adminPermission = Permission::findOrCreate('shared action', 'web', UserScope::ADMIN);
        $vendorPermission = Permission::findOrCreate('shared action', 'web', UserScope::VENDOR);
        $clientPermission = Permission::findOrCreate('shared action', 'web', UserScope::CLIENT);

        $vendor = User::factory()->create(['role' => UserScope::VENDOR]);
        setPermissionsTeamId($vendor->id);

        $role = Role::create([
            'name' => 'Vendor test',
            'guard_name' => 'web',
            'team_id' => $vendor->id,
        ]);
        $vendor->assignRole($role);

        // Simulate a legacy pivot containing an out-of-scope assignment.
        $role->givePermissionTo($adminPermission);
        $vendor->permissions()->attach($clientPermission, ['team_id' => $vendor->id]);
        $vendor->refresh();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertFalse($vendor->hasPermissionTo('shared action'));
        $this->assertFalse($vendor->can('shared action'));
        $this->assertFalse($vendor->hasPermissionTo($adminPermission->id));
        $this->assertFalse($vendor->hasPermissionTo($clientPermission));
        $this->assertFalse($vendor->hasDirectPermission($clientPermission));
        $this->assertCount(0, $vendor->getAllPermissions());
        $this->assertCount(0, $vendor->getPermissionNames());

        $role->syncPermissions([$vendorPermission]);
        $vendor->refresh();

        $this->assertTrue($vendor->hasPermissionTo('shared action'));
        $this->assertTrue($vendor->can('shared action'));
        $this->assertTrue($vendor->hasPermissionTo($vendorPermission->id));
        $this->assertSame([$vendorPermission->id], $vendor->getAllPermissions()->pluck('id')->all());

        $this->expectException(PermissionDoesNotExist::class);

        $vendor->givePermissionTo($adminPermission);
    }

    public function test_direct_assignments_resolve_by_user_scope(): void
    {
        $name = 'shared action';

        foreach (UserScope::cases() as $scope) {
            Permission::findOrCreate($name, 'web', $scope);
        }

        foreach (UserScope::cases() as $scope) {
            $user = User::factory()->create(['role' => $scope]);
            setPermissionsTeamId($scope === UserScope::VENDOR ? $user->id : 1);

            $user->givePermissionTo($name);

            $this->assertTrue($user->hasDirectPermission($name));
            $this->assertTrue($user->can($name));
            $this->assertSame([$scope], $user->getAllPermissions()->pluck('scope')->all());
        }
    }

    public function test_seeded_super_admin_cannot_use_vendor_only_permissions(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $admin = User::where('email', 'admin@baytfolio.com')->firstOrFail();
        setPermissionsTeamId(1);

        $this->assertTrue($admin->can('manage products'));
        $this->assertFalse($admin->can('vendor.rooms.view'));
        $this->assertSame([UserScope::ADMIN], $admin->getAllPermissions()->pluck('scope')->unique()->values()->all());

        $client = User::where('email', 'client@example.com')->firstOrFail();
        $this->assertTrue($client->can('view profile'));
        $this->assertFalse($client->can('manage products'));
        $this->assertSame([UserScope::CLIENT], $client->getAllPermissions()->pluck('scope')->unique()->values()->all());
    }

    public function test_migration_preserves_legacy_permission_ids_and_repairs_shared_assignments(): void
    {
        $migration = require database_path('migrations/2026_12_13_140000_scope_permission_uniqueness.php');
        $migration->down();

        $admin = User::factory()->create(['role' => UserScope::ADMIN]);
        $vendor = User::factory()->create(['role' => UserScope::VENDOR]);
        $client = User::factory()->create(['role' => UserScope::CLIENT]);

        $adminRole = Role::create(['name' => 'Legacy Admin', 'guard_name' => 'web', 'team_id' => null]);
        $vendorRole = Role::create(['name' => 'Legacy Vendor', 'guard_name' => 'web', 'team_id' => $vendor->id]);

        $adminId = DB::table('permissions')->insertGetId(['name' => 'manage users', 'guard_name' => 'web', 'scope' => 0]);
        $sharedId = DB::table('permissions')->insertGetId(['name' => 'manage products', 'guard_name' => 'web', 'scope' => 1]);
        $profileId = DB::table('permissions')->insertGetId(['name' => 'view profile', 'guard_name' => 'web', 'scope' => 1]);

        DB::table('role_has_permissions')->insert([
            ['permission_id' => $adminId, 'role_id' => $adminRole->id],
            ['permission_id' => $sharedId, 'role_id' => $adminRole->id],
            ['permission_id' => $sharedId, 'role_id' => $vendorRole->id],
        ]);

        setPermissionsTeamId(1);
        $admin->assignRole($adminRole);
        DB::table('model_has_permissions')->insert([
            'permission_id' => $profileId,
            'model_id' => $client->id,
            'model_type' => $client->getMorphClass(),
            'team_id' => 1,
        ]);

        setPermissionsTeamId($vendor->id);
        $vendor->assignRole($vendorRole);

        $migration->up();

        $this->assertDatabaseHas('permissions', ['id' => $adminId, 'scope' => UserScope::ADMIN->value]);
        $this->assertDatabaseHas('permissions', ['id' => $sharedId, 'scope' => UserScope::VENDOR->value]);
        $this->assertDatabaseHas('permissions', ['id' => $profileId, 'scope' => UserScope::VENDOR->value]);

        $adminSharedId = Permission::forAdmin()->where('name', 'manage products')->value('id');
        $clientProfileId = Permission::forClient()->where('name', 'view profile')->value('id');

        $this->assertNotNull($adminSharedId);
        $this->assertNotNull($clientProfileId);
        $this->assertDatabaseHas('role_has_permissions', ['permission_id' => $adminSharedId, 'role_id' => $adminRole->id]);
        $this->assertDatabaseMissing('role_has_permissions', ['permission_id' => $sharedId, 'role_id' => $adminRole->id]);
        $this->assertDatabaseHas('role_has_permissions', ['permission_id' => $sharedId, 'role_id' => $vendorRole->id]);
        $this->assertDatabaseHas('model_has_permissions', ['permission_id' => $clientProfileId, 'model_id' => $client->id]);
        $this->assertDatabaseMissing('model_has_permissions', ['permission_id' => $profileId, 'model_id' => $client->id]);

        setPermissionsTeamId(1);
        $this->assertTrue($admin->fresh()->hasPermissionTo('manage products'));
        $this->assertTrue($client->fresh()->hasPermissionTo('view profile'));

        setPermissionsTeamId($vendor->id);
        $this->assertTrue($vendor->fresh()->hasPermissionTo('manage products'));
        $this->assertFalse($vendor->fresh()->hasPermissionTo('manage users'));
    }
}
