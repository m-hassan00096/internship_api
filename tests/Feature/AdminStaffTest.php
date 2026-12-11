<?php

namespace Tests\Feature;

use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStaffTest extends TestCase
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

    public function test_unauthenticated_user_cannot_access_staff_endpoints(): void
    {
        $this->getJson(route('admin.staff.index'))->assertUnauthorized();
        $this->getJson(route('admin.staff.roles'))->assertUnauthorized();
        $this->postJson(route('admin.staff.store'), [])->assertUnauthorized();
        $this->getJson(route('admin.staff.show', ['id' => 1]))->assertUnauthorized();
        $this->putJson(route('admin.staff.update', ['id' => 1]), [])->assertUnauthorized();
        $this->deleteJson(route('admin.staff.destroy', ['id' => 1]))->assertUnauthorized();
    }

    public function test_non_admin_cannot_access_staff_endpoints(): void
    {
        $vendor = User::factory()->create(['role' => UserScope::VENDOR]);
        $client = User::factory()->create(['role' => UserScope::CLIENT]);

        $this->actingAs($vendor, 'web')
            ->getJson(route('admin.staff.index'))
            ->assertForbidden();

        $this->actingAs($client, 'web')
            ->getJson(route('admin.staff.index'))
            ->assertForbidden();
    }

    public function test_admin_without_permissions_cannot_access_staff_endpoints(): void
    {
        $plainAdmin = User::factory()->create([
            'role' => UserScope::ADMIN,
            'user_active' => UserActive::ACTIVE,
        ]);

        $this->actingAs($plainAdmin, 'web')
            ->getJson(route('admin.staff.index'))
            ->assertForbidden();
    }

    public function test_super_admin_can_list_staff_with_roles_matrix(): void
    {
        $response = $this->actingAs($this->superAdmin, 'web')
            ->getJson(route('admin.staff.index'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'items' => [
                        '*' => [
                            'id',
                            'name',
                            'email',
                            'avatar',
                            'role' => [
                                'name',
                                'label',
                                'description',
                            ],
                            'status' => [
                                'key',
                                'label',
                            ],
                            'lastLoginAt',
                            'createdAt',
                        ],
                    ],
                    'pagination' => [
                        'currentPage',
                        'lastPage',
                        'perPage',
                        'total',
                    ],
                    'rolesMatrix' => [
                        '*' => [
                            'name',
                            'label',
                            'description',
                            'membersCount',
                        ],
                    ],
                ],
            ]);

        $rolesMatrix = $response->json('data.rolesMatrix');
        $this->assertCount(5, $rolesMatrix);

        $roleNames = array_column($rolesMatrix, 'name');
        $this->assertContains('Super Admin', $roleNames);
        $this->assertContains('Commercial Admin', $roleNames);
        $this->assertContains('Operations Admin', $roleNames);
        $this->assertContains('CMS Admin', $roleNames);
        $this->assertContains('Moderator', $roleNames);
    }

    public function test_can_filter_staff_by_search_role_and_status(): void
    {
        $responseSearch = $this->actingAs($this->superAdmin, 'web')
            ->getJson(route('admin.staff.index', ['search' => 'commercial@baytfolio.com']));

        $responseSearch->assertOk()
            ->assertJsonPath('success', true);

        $items = $responseSearch->json('data.items');
        $this->assertNotEmpty($items);
        $this->assertSame('commercial@baytfolio.com', $items[0]['email']);

        $responseRole = $this->actingAs($this->superAdmin, 'web')
            ->getJson(route('admin.staff.index', ['role' => 'CMS Admin']));

        $responseRole->assertOk();
        $roleItems = $responseRole->json('data.items');
        foreach ($roleItems as $item) {
            $this->assertSame('CMS Admin', $item['role']['name']);
        }

        $responseStatus = $this->actingAs($this->superAdmin, 'web')
            ->getJson(route('admin.staff.index', ['status' => 'blocked']));

        $responseStatus->assertOk();
        $blockedItems = $responseStatus->json('data.items');
        foreach ($blockedItems as $item) {
            $this->assertSame('blocked', $item['status']['key']);
        }
    }

    public function test_can_get_roles_list(): void
    {
        $response = $this->actingAs($this->superAdmin, 'web')
            ->getJson(route('admin.staff.roles'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(5, 'data');
    }

    public function test_super_admin_can_create_new_staff_member(): void
    {
        $payload = [
            'name' => 'طارق العمري',
            'email' => 'tariq.ops@baytfolio.com',
            'phone' => '01099887766',
            'password' => 'SecretPass123!',
            'role' => 'Operations Admin',
            'userActive' => 'active',
        ];

        $response = $this->actingAs($this->superAdmin, 'web')
            ->postJson(route('admin.staff.store'), $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'طارق العمري')
            ->assertJsonPath('data.email', 'tariq.ops@baytfolio.com')
            ->assertJsonPath('data.role.name', 'Operations Admin')
            ->assertJsonPath('data.status.key', 'active');

        $this->assertDatabaseHas('users', [
            'email' => 'tariq.ops@baytfolio.com',
            'role' => UserScope::ADMIN->value,
            'user_active' => UserActive::ACTIVE->value,
        ]);

        $createdUser = User::where('email', 'tariq.ops@baytfolio.com')->first();
        $this->assertNotNull($createdUser);
        $this->assertTrue(Hash::check('SecretPass123!', $createdUser->password));
        setPermissionsTeamId(1);
        $this->assertTrue($createdUser->hasRole('Operations Admin'));
    }

    public function test_create_staff_validates_required_fields_and_unique_email(): void
    {
        $this->actingAs($this->superAdmin, 'web')
            ->postJson(route('admin.staff.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password', 'role']);

        $existingUser = User::where('role', UserScope::ADMIN)->first();

        $this->actingAs($this->superAdmin, 'web')
            ->postJson(route('admin.staff.store'), [
                'name' => 'شخص مكرر',
                'email' => $existingUser->email,
                'password' => 'Password123!',
                'role' => 'CMS Admin',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_super_admin_can_view_single_staff_member(): void
    {
        $member = User::where('email', 'commercial@baytfolio.com')->first();

        $response = $this->actingAs($this->superAdmin, 'web')
            ->getJson(route('admin.staff.show', ['id' => $member->id]));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $member->id)
            ->assertJsonPath('data.email', 'commercial@baytfolio.com')
            ->assertJsonPath('data.role.name', 'Commercial Admin');
    }

    public function test_super_admin_can_update_staff_member(): void
    {
        $member = User::where('email', 'commercial@baytfolio.com')->first();

        $payload = [
            'name' => 'محمد أحمد المحدث',
            'role' => 'Moderator',
            'userActive' => 'blocked',
            'password' => 'NewPassword123!',
        ];

        $response = $this->actingAs($this->superAdmin, 'web')
            ->putJson(route('admin.staff.update', ['id' => $member->id]), $payload);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'محمد أحمد المحدث')
            ->assertJsonPath('data.role.name', 'Moderator')
            ->assertJsonPath('data.status.key', 'blocked');

        $member->refresh();
        $this->assertSame('محمد أحمد المحدث', $member->name);
        $this->assertSame(UserActive::BLOCKED, $member->user_active);
        $this->assertTrue(Hash::check('NewPassword123!', $member->password));
        setPermissionsTeamId(1);
        $this->assertTrue($member->hasRole('Moderator'));
    }

    public function test_staff_cannot_block_themselves(): void
    {
        $response = $this->actingAs($this->superAdmin, 'web')
            ->putJson(route('admin.staff.update', ['id' => $this->superAdmin->id]), [
                'userActive' => 'blocked',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['userActive']);
    }

    public function test_super_admin_can_delete_staff_member(): void
    {
        $member = User::where('email', 'support.ops@baytfolio.com')->first();

        $response = $this->actingAs($this->superAdmin, 'web')
            ->deleteJson(route('admin.staff.destroy', ['id' => $member->id]));

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('users', ['id' => $member->id]);
    }

    public function test_staff_cannot_delete_themselves(): void
    {
        $response = $this->actingAs($this->superAdmin, 'web')
            ->deleteJson(route('admin.staff.destroy', ['id' => $this->superAdmin->id]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['user']);
    }
}
