<?php

namespace Tests\Feature;

use App\Enums\PermissionScope;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleAndPermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_permissions_with_model_events_disabled(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('permissions', [
            'name' => 'manage products',
            'guard_name' => 'web',
            'scope' => PermissionScope::VENDOR->value,
        ]);

        $vendor = User::where('email', 'vendor1@example.com')->firstOrFail();
        setPermissionsTeamId($vendor->id);

        $this->assertTrue($vendor->hasPermissionTo('manage products'));
        $this->assertFalse($vendor->hasPermissionTo('manage users'));

        $admin = User::where('email', 'admin@baytfolio.com')->firstOrFail();
        setPermissionsTeamId(1);

        $this->assertTrue($admin->hasPermissionTo('manage products'));
        $this->assertTrue($admin->hasPermissionTo('manage users'));
    }

    public function test_role_and_permission_seeder_can_be_run_again_without_duplicate_records(): void
    {
        Model::withoutEvents(fn () => $this->seed(RoleAndPermissionSeeder::class));

        $permissionIds = Permission::orderBy('id')->pluck('id')->all();
        $roleIds = Role::orderBy('id')->pluck('id')->all();

        Model::withoutEvents(fn () => $this->seed(RoleAndPermissionSeeder::class));

        $this->assertSame($permissionIds, Permission::orderBy('id')->pluck('id')->all());
        $this->assertSame($roleIds, Role::orderBy('id')->pluck('id')->all());
        $this->assertSame(1, Permission::where('name', 'manage products')->where('guard_name', 'web')->count());

        $vendor = User::where('email', 'vendor1@example.com')->firstOrFail();
        setPermissionsTeamId($vendor->id);

        $this->assertTrue($vendor->hasPermissionTo('manage products'));
        $this->assertFalse($vendor->hasPermissionTo('manage users'));
    }
}
