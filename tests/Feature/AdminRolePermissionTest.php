<?php

namespace Tests\Feature;

use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRolePermissionTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        setPermissionsTeamId(1);
        $this->superAdmin = User::factory()->create([
            'name' => 'المدير العام التجريبي',
            'email' => 'superadmin.test@baytfolio.com',
            'role' => UserScope::ADMIN,
            'user_active' => UserActive::ACTIVE,
        ]);
        $this->superAdmin->assignRole('Super Admin');
    }

    public function test_unauthenticated_user_cannot_access_role_permissions_endpoints(): void
    {
        $this->getJson(route('admin.roles.permissions.show', ['role' => 'Commercial Admin']))
            ->assertUnauthorized();

        $this->putJson(route('admin.roles.permissions.update', ['role' => 'Commercial Admin']), [])
            ->assertUnauthorized();
    }

    public function test_non_admin_cannot_access_role_permissions_endpoints(): void
    {
        $client = User::factory()->create(['role' => UserScope::CLIENT]);

        $this->actingAs($client, 'web')
            ->getJson(route('admin.roles.permissions.show', ['role' => 'Commercial Admin']))
            ->assertForbidden();

        $this->actingAs($client, 'web')
            ->putJson(route('admin.roles.permissions.update', ['role' => 'Commercial Admin']), [])
            ->assertForbidden();
    }

    public function test_super_admin_can_view_role_permissions_tree(): void
    {
        $response = $this->actingAs($this->superAdmin, 'web')
            ->getJson(route('admin.roles.permissions.show', ['role' => 'Commercial Admin']));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'role' => [
                        'name',
                        'label',
                        'description',
                        'membersCount',
                        'lastUpdatedAt',
                    ],
                    'modules' => [
                        '*' => [
                            'id',
                            'title',
                            'permissions' => [
                                '*' => [
                                    'key',
                                    'title',
                                    'description',
                                    'granted',
                                    'isSensitive',
                                ],
                            ],
                        ],
                    ],
                ],
            ]);

        $modules = $response->json('data.modules');
        $this->assertCount(11, $modules);

        $firstModule = $modules[0];
        $this->assertSame(1, $firstModule['id']);
        $this->assertNotEmpty($firstModule['permissions']);
        $this->assertArrayHasKey('granted', $firstModule['permissions'][0]);
        $this->assertContains($firstModule['permissions'][0]['granted'], [0, 1]);
        $this->assertContains($firstModule['permissions'][0]['isSensitive'], [0, 1]);
    }

    public function test_viewing_non_existent_role_returns_not_found(): void
    {
        $response = $this->actingAs($this->superAdmin, 'web')
            ->getJson(route('admin.roles.permissions.show', ['role' => 'NonExistentRole']));

        $response->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_super_admin_can_update_role_permissions(): void
    {
        $newPermissions = [
            'view vendor registrations',
            'manage vendor registrations',
            'view showrooms',
            'view reports',
        ];

        $response = $this->actingAs($this->superAdmin, 'web')
            ->putJson(route('admin.roles.permissions.update', ['role' => 'Commercial Admin']), [
                'permissions' => $newPermissions,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', __('admin/roles.messages.updated'));

        $modules = $response->json('data.modules');
        $this->assertCount(11, $modules);

        // Verify module 1 has view vendor registrations granted = 1
        $module1 = $modules[0];
        $perm1 = collect($module1['permissions'])->firstWhere('key', 'view vendor registrations');
        $this->assertSame(1, $perm1['granted']);
    }

    public function test_cannot_update_super_admin_role_permissions(): void
    {
        $response = $this->actingAs($this->superAdmin, 'web')
            ->putJson(route('admin.roles.permissions.update', ['role' => 'Super Admin']), [
                'permissions' => ['view reports'],
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);
    }

    public function test_admin_cannot_assign_vendor_only_permission(): void
    {
        $this->actingAs($this->superAdmin, 'web')
            ->putJson(route('admin.roles.permissions.update', ['role' => 'Commercial Admin']), [
                'permissions' => ['vendor.rooms.view'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['permissions.0']);
    }

    public function test_update_role_permissions_validates_required_array_and_valid_permission_names(): void
    {
        $this->actingAs($this->superAdmin, 'web')
            ->putJson(route('admin.roles.permissions.update', ['role' => 'Commercial Admin']), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['permissions']);

        $this->actingAs($this->superAdmin, 'web')
            ->putJson(route('admin.roles.permissions.update', ['role' => 'Commercial Admin']), [
                'permissions' => ['non.existent.permission.key'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['permissions.0']);
    }
}
