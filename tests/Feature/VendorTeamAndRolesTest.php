<?php

namespace Tests\Feature;

use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Models\Showroom;
use App\Models\User;
use App\Services\V1\Vendor\VendorRolePermissionService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VendorTeamAndRolesTest extends TestCase
{
    use RefreshDatabase;

    private function createVendorOwner(string $name = 'أحمد خالد'): array
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $owner = User::factory()->create([
            'name' => $name,
            'role' => UserScope::VENDOR,
            'manager_id' => null,
            'user_active' => UserActive::ACTIVE,
        ]);

        Showroom::factory()->create(['user_id' => $owner->id]);

        app(VendorRolePermissionService::class)->ensureDefaultTeamRoles($owner->id);

        setPermissionsTeamId($owner->id);
        $ownerRole = Role::where('guard_name', 'web')->where('team_id', $owner->id)->where('name', 'Owner')->first();
        $owner->syncRoles([$ownerRole]);

        return [$owner, $ownerRole];
    }

    public function test_unauthenticated_and_non_vendor_cannot_access_team_and_roles(): void
    {
        $this->getJson(route('vendor.team.index'))->assertUnauthorized();
        $this->getJson(route('vendor.roles.index'))->assertUnauthorized();

        $client = User::factory()->create(['role' => UserScope::CLIENT]);

        $this->actingAs($client, 'web')
            ->getJson(route('vendor.team.index'))
            ->assertForbidden();

        $this->actingAs($client, 'web')
            ->getJson(route('vendor.roles.index'))
            ->assertForbidden();
    }

    public function test_vendor_can_list_team_members_with_quota_and_filters(): void
    {
        [$owner] = $this->createVendorOwner();

        setPermissionsTeamId($owner->id);
        $managerRole = Role::where('team_id', $owner->id)->where('name', 'Manager')->first();
        $moderatorRole = Role::where('team_id', $owner->id)->where('name', 'Review Moderator')->first();

        $member1 = User::factory()->create([
            'name' => 'سارة محمد',
            'email' => 'sara@example.com',
            'role' => UserScope::VENDOR,
            'manager_id' => $owner->id,
            'user_active' => UserActive::ACTIVE,
        ]);
        $member1->syncRoles([$managerRole]);

        $member2 = User::factory()->create([
            'name' => 'ندى حسن',
            'email' => 'nada@example.com',
            'role' => UserScope::VENDOR,
            'manager_id' => $owner->id,
            'user_active' => UserActive::PENDING_PASSWORD,
        ]);
        $member2->syncRoles([$moderatorRole]);

        // Another showroom's member must NOT appear
        [$otherOwner] = $this->createVendorOwner('تاجر آخر');
        User::factory()->create([
            'name' => 'موظف خارجي',
            'role' => UserScope::VENDOR,
            'manager_id' => $otherOwner->id,
        ]);

        $response = $this->actingAs($owner, 'web')
            ->getJson(route('vendor.team.index'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.quota.used', 3)
            ->assertJsonPath('data.quota.max', 10)
            ->assertJsonPath('data.quota.remaining', 7)
            ->assertJsonCount(3, 'data.items')
            ->assertJsonPath('data.items.0.id', $owner->id)
            ->assertJsonPath('data.items.0.isOwner', 1);

        // Filter by search
        $this->actingAs($owner, 'web')
            ->getJson(route('vendor.team.index', ['search' => 'سارة']))
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $member1->id);

        // Filter by role
        $this->actingAs($owner, 'web')
            ->getJson(route('vendor.team.index', ['role' => 'Review Moderator']))
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $member2->id);

        // Filter by status = pending
        $this->actingAs($owner, 'web')
            ->getJson(route('vendor.team.index', ['status' => 'pending']))
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $member2->id);
    }

    public function test_vendor_can_invite_update_and_delete_team_member_with_avatar(): void
    {
        Storage::fake('public');
        [$owner] = $this->createVendorOwner();

        $avatar = UploadedFile::fake()->create('avatar.png', 100, 'image/png');

        // Create member
        $createResponse = $this->actingAs($owner, 'web')
            ->withHeader('Accept-Language', 'ar')
            ->post(route('vendor.team.store'), [
                'name' => 'محمد علي',
                'email' => 'mohamed.ali@example.com',
                'role' => 'Content Editor',
                'status' => 'active',
                'avatar' => $avatar,
            ]);

        $createResponse->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'محمد علي')
            ->assertJsonPath('data.role.name', 'Content Editor')
            ->assertJsonPath('data.isOwner', 0)
            ->assertJsonPath('data.status.key', 'active');

        $memberId = $createResponse->json('data.id');
        $member = User::find($memberId);
        $this->assertNotNull($member->avatar);
        Storage::disk('public')->assertExists($member->avatar);

        // Cannot assign Owner role
        $this->actingAs($owner, 'web')
            ->postJson(route('vendor.team.store'), [
                'name' => 'محاولة مالك',
                'email' => 'try.owner@example.com',
                'role' => 'Owner',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);

        // Update member role and status
        $this->actingAs($owner, 'web')
            ->putJson(route('vendor.team.update', $memberId), [
                'role' => 'Manager',
                'status' => 'blocked',
            ])
            ->assertOk()
            ->assertJsonPath('data.role.name', 'Manager')
            ->assertJsonPath('data.status.key', 'blocked');

        // Delete member
        $this->actingAs($owner, 'web')
            ->deleteJson(route('vendor.team.destroy', $memberId))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('users', ['id' => $memberId]);

        // Cannot delete Owner
        $this->actingAs($owner, 'web')
            ->deleteJson(route('vendor.team.destroy', $owner->id))
            ->assertUnprocessable();
    }

    public function test_vendor_team_enforces_max_ten_members_quota(): void
    {
        [$owner] = $this->createVendorOwner();

        // Owner + 9 employees = 10
        User::factory()->count(9)->create([
            'role' => UserScope::VENDOR,
            'manager_id' => $owner->id,
        ]);

        $this->actingAs($owner, 'web')
            ->postJson(route('vendor.team.store'), [
                'name' => 'عضو رقم 11',
                'email' => 'member11@example.com',
                'role' => 'Manager',
            ])
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_vendor_can_list_and_manage_custom_roles(): void
    {
        [$owner, $ownerRole] = $this->createVendorOwner();

        // Default 4 roles exist, Owner is protected and carries the 7 permission modules
        $rolesList = $this->actingAs($owner, 'web')
            ->getJson(route('vendor.roles.index'));

        $rolesList->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.name', 'Owner')
            ->assertJsonPath('data.0.isProtected', 1)
            ->assertJsonCount(7, 'data.0.modules');

        // Create custom role
        $createRole = $this->actingAs($owner, 'web')
            ->postJson(route('vendor.roles.store'), [
                'name' => 'منسق المعرض',
                'description' => 'مسؤول عن متابعة الغرف والترويج فقط.',
                'permissions' => ['vendor.rooms.view', 'vendor.promotions.view'],
            ]);

        $createRole->assertCreated()
            ->assertJsonPath('data.name', 'منسق المعرض')
            ->assertJsonPath('data.description', 'مسؤول عن متابعة الغرف والترويج فقط.')
            ->assertJsonPath('data.activePermissionsCount', 2)
            ->assertJsonPath('data.isProtected', 0);

        $customRoleId = $createRole->json('data.id');

        // Update custom role
        $this->actingAs($owner, 'web')
            ->putJson(route('vendor.roles.update', $customRoleId), [
                'permissions' => ['vendor.rooms.view', 'vendor.rooms.create', 'vendor.promotions.view'],
            ])
            ->assertOk()
            ->assertJsonPath('data.activePermissionsCount', 3);

        // Cannot modify or delete Owner role
        $this->actingAs($owner, 'web')
            ->putJson(route('vendor.roles.update', $ownerRole->id), [
                'permissions' => ['vendor.rooms.view'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);

        $this->actingAs($owner, 'web')
            ->deleteJson(route('vendor.roles.destroy', $ownerRole->id))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);

        // Cannot delete role that has an assigned member
        $member = $this->actingAs($owner, 'web')
            ->postJson(route('vendor.team.store'), [
                'name' => 'عضو جديد',
                'email' => 'custom.role.member@example.com',
                'role' => (string) $customRoleId,
            ])
            ->assertCreated();

        $this->actingAs($owner, 'web')
            ->deleteJson(route('vendor.roles.destroy', $customRoleId))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);

        // Remove member, then role can be deleted
        $this->actingAs($owner, 'web')
            ->deleteJson(route('vendor.team.destroy', $member->json('data.id')))
            ->assertOk();

        $this->actingAs($owner, 'web')
            ->deleteJson(route('vendor.roles.destroy', $customRoleId))
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_vendor_cannot_access_or_modify_another_showroom_team_or_roles(): void
    {
        [$owner1] = $this->createVendorOwner('مالك أول');
        [$owner2, $owner2Role] = $this->createVendorOwner('مالك ثاني');

        setPermissionsTeamId($owner2->id);
        $otherManagerRole = Role::where('team_id', $owner2->id)->where('name', 'Manager')->first();
        $otherMember = User::factory()->create([
            'role' => UserScope::VENDOR,
            'manager_id' => $owner2->id,
        ]);
        $otherMember->syncRoles([$otherManagerRole]);

        $this->actingAs($owner1, 'web')
            ->putJson(route('vendor.team.update', $otherMember->id), [
                'name' => 'تعديل مرفوض',
            ])
            ->assertNotFound();

        $this->actingAs($owner1, 'web')
            ->deleteJson(route('vendor.team.destroy', $otherMember->id))
            ->assertNotFound();

        $this->actingAs($owner1, 'web')
            ->putJson(route('vendor.roles.update', $otherManagerRole->id), [
                'permissions' => ['vendor.rooms.view'],
            ])
            ->assertNotFound();

        $this->actingAs($owner1, 'web')
            ->deleteJson(route('vendor.roles.destroy', $owner2Role->id))
            ->assertNotFound();
    }
}
