<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\ShowroomStatus;
use App\Enums\UserScope;
use App\Enums\VerificationStatus;
use App\Models\BusinessType;
use App\Models\Package;
use App\Models\Room;
use App\Models\Showroom;
use App\Models\ShowroomBranch;
use App\Models\ShowroomContract;
use App\Models\ShowroomVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorShowroomTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_showroom_endpoints(): void
    {
        $this->getJson(route('vendor.showroom.show'))->assertUnauthorized();
        $this->getJson(route('vendor.showroom.contract'))->assertUnauthorized();
        $this->getJson(route('vendor.showroom.verification'))->assertUnauthorized();
        $this->postJson(route('vendor.showroom.verification.apply'), ['month' => 6])->assertUnauthorized();
        $this->getJson(route('vendor.showroom.branches'))->assertUnauthorized();
    }

    public function test_non_vendor_user_cannot_access_showroom_endpoints(): void
    {
        $client = User::factory()->create(['role' => UserScope::CLIENT]);

        $this->actingAs($client, 'web')
            ->getJson(route('vendor.showroom.show'))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_vendor_owner_can_view_their_showroom_profile(): void
    {
        $owner = User::factory()->create(['role' => UserScope::VENDOR, 'manager_id' => null]);
        $type = BusinessType::factory()->create([
            'name' => ['ar' => 'أثاث مودرن', 'en' => 'Modern Furniture'],
        ]);

        $showroom = Showroom::factory()->create([
            'user_id' => $owner->id,
            'business_type_id' => $type->id,
            'name' => 'معرض تراك للأثاث',
            'slug' => 'track-furniture',
            'bio' => 'معرض ومصنع متخصص في الأثاث المنزلي',
            'phone' => '01012345678',
            'status' => ShowroomStatus::ACTIVE,
        ]);

        $contract = ShowroomContract::factory()->create([
            'showrooms_id' => $showroom->id,
            'contract_number' => 'CNT-2026-0001',
            'max_rooms' => 20,
            'max_packages' => 5,
            'status' => ContractStatus::ACTIVE,
        ]);

        $response = $this->actingAs($owner, 'web')
            ->withHeader('Accept-Language', 'ar')
            ->getJson(route('vendor.showroom.show'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $showroom->id)
            ->assertJsonPath('data.name', 'معرض تراك للأثاث')
            ->assertJsonPath('data.bio', 'معرض ومصنع متخصص في الأثاث المنزلي')
            ->assertJsonPath('data.phone', '01012345678')
            ->assertJsonPath('data.businessType.name', 'أثاث مودرن')
            ->assertJsonPath('data.status.value', ShowroomStatus::ACTIVE->value)
            ->assertJsonPath('data.status.label', 'نشط')
            ->assertJsonPath('data.isVerified', 0)
            ->assertJsonMissingPath('data.activeContract')
            ->assertJsonMissingPath('data.activeVerification')
            ->assertJsonMissingPath('data.branches');
    }

    public function test_vendor_employee_views_their_owner_showroom_profile(): void
    {
        $owner = User::factory()->create(['role' => UserScope::VENDOR, 'manager_id' => null]);
        $employee = User::factory()->create(['role' => UserScope::VENDOR, 'manager_id' => $owner->id]);

        $showroom = Showroom::factory()->create([
            'user_id' => $owner->id,
            'name' => 'معرض القمة',
            'slug' => 'qimma-showroom',
        ]);

        $response = $this->actingAs($employee, 'web')
            ->getJson(route('vendor.showroom.show'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $showroom->id)
            ->assertJsonPath('data.name', 'معرض القمة');
    }

    public function test_vendor_can_view_active_contract_and_limits(): void
    {
        $owner = User::factory()->create(['role' => UserScope::VENDOR]);
        $showroom = Showroom::factory()->create(['user_id' => $owner->id]);

        $contract = ShowroomContract::factory()->create([
            'showrooms_id' => $showroom->id,
            'contract_number' => 'CNT-2026-9999',
            'started_at' => now()->toDateString(),
            'end_at' => now()->addDays(30)->toDateString(),
            'max_rooms' => 50,
            'max_packages' => 15,
            'amount' => 15000.00,
            'status' => ContractStatus::ACTIVE,
        ]);

        Room::factory()->count(2)->create(['showrooms_id' => $showroom->id]);
        Package::factory()->count(1)->create(['showrooms_id' => $showroom->id]);

        $response = $this->actingAs($owner, 'web')
            ->withHeader('Accept-Language', 'ar')
            ->getJson(route('vendor.showroom.contract'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $contract->id)
            ->assertJsonPath('data.contractNumber', 'CNT-2026-9999')
            ->assertJsonPath('data.maxRooms', 50)
            ->assertJsonPath('data.maxPackages', 15)
            ->assertJsonPath('data.usage.rooms.used', 2)
            ->assertJsonPath('data.usage.rooms.max', 50)
            ->assertJsonPath('data.usage.rooms.remaining', 48)
            ->assertJsonPath('data.usage.packages.used', 1)
            ->assertJsonPath('data.usage.packages.max', 15)
            ->assertJsonPath('data.usage.packages.remaining', 14)
            ->assertJsonPath('data.status.label', 'ساري')
            ->assertJsonPath('data.isExpired', 0);
    }

    public function test_vendor_can_apply_for_blue_badge_verification(): void
    {
        $owner = User::factory()->create(['role' => UserScope::VENDOR]);
        $showroom = Showroom::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($owner, 'web')
            ->withHeader('Accept-Language', 'ar')
            ->postJson(route('vendor.showroom.verification.apply'), [
                'month' => 6,
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'تم تقديم طلب توثيق المعرض بنجاح وهو قيد المراجعة.')
            ->assertJsonPath('data.month', 6)
            ->assertJsonPath('data.monthlyPrice', 1500)
            ->assertJsonPath('data.totalAmount', 9000)
            ->assertJsonPath('data.status.value', VerificationStatus::PENDING->value)
            ->assertJsonPath('data.status.label', 'قيد المراجعة')
            ->assertJsonPath('data.isActive', 0);

        $this->assertDatabaseHas('showrooms_verification', [
            'showrooms_id' => $showroom->id,
            'month' => 6,
            'monthly_price' => 1500.00,
            'total_amount' => 9000.00,
            'status' => VerificationStatus::PENDING->value,
        ]);
    }

    public function test_vendor_cannot_apply_for_duplicate_pending_verification(): void
    {
        $owner = User::factory()->create(['role' => UserScope::VENDOR]);
        $showroom = Showroom::factory()->create(['user_id' => $owner->id]);

        ShowroomVerification::factory()->create([
            'showrooms_id' => $showroom->id,
            'status' => VerificationStatus::PENDING,
        ]);

        $response = $this->actingAs($owner, 'web')
            ->withHeader('Accept-Language', 'ar')
            ->postJson(route('vendor.showroom.verification.apply'), [
                'month' => 3,
            ]);

        $response->assertBadRequest()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', __('vendor/showroom.errors.pending_verification_exists'));
    }

    public function test_vendor_without_showroom_receives_not_found_error(): void
    {
        $owner = User::factory()->create(['role' => UserScope::VENDOR]);

        $response = $this->actingAs($owner, 'web')
            ->withHeader('Accept-Language', 'ar')
            ->getJson(route('vendor.showroom.show'));

        $response->assertBadRequest()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'المعرض غير موجود.');
    }

    public function test_vendor_can_view_their_showroom_branches(): void
    {
        $owner = User::factory()->create(['role' => UserScope::VENDOR, 'manager_id' => null]);
        $showroom = Showroom::factory()->create(['user_id' => $owner->id]);

        ShowroomBranch::factory()->count(2)->create([
            'showrooms_id' => $showroom->id,
        ]);

        $response = $this->actingAs($owner, 'web')
            ->getJson(route('vendor.showroom.branches'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');
    }

    public function test_vendor_can_update_showroom_profile_and_media(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => UserScope::VENDOR]);
        $type1 = BusinessType::factory()->create();
        $type2 = BusinessType::factory()->create(['name' => ['ar' => 'مطابخ وديكور', 'en' => 'Kitchens & Decor']]);

        $showroom = Showroom::factory()->create([
            'user_id' => $owner->id,
            'business_type_id' => $type1->id,
            'name' => 'اسم المعرض القديم',
        ]);

        $logo = UploadedFile::fake()->create('logo.png', 100, 'image/png');
        $cover = UploadedFile::fake()->create('cover.jpg', 200, 'image/jpeg');

        $response = $this->actingAs($owner, 'web')
            ->withHeader('Accept-Language', 'ar')
            ->post(route('vendor.showroom.update'), [
                '_method' => 'PUT',
                'name' => 'أثاث تراك المحدث',
                'businessTypeId' => $type2->id,
                'bio' => 'نبذة محدثة عن المعرض.',
                'phone' => '+201012345678',
                'whatsapp' => '+201098765432',
                'logo' => $logo,
                'coverImage' => $cover,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', __('vendor/showroom.messages.updated_success'))
            ->assertJsonPath('data.name', 'أثاث تراك المحدث')
            ->assertJsonPath('data.businessType.id', $type2->id)
            ->assertJsonPath('data.bio', 'نبذة محدثة عن المعرض.')
            ->assertJsonPath('data.phone', '+201012345678')
            ->assertJsonPath('data.whatsapp', '+201098765432');

        $fresh = $showroom->fresh();
        $this->assertNotNull($fresh->logo);
        $this->assertNotNull($fresh->cover_image);
        Storage::disk('public')->assertExists($fresh->logo);
        Storage::disk('public')->assertExists($fresh->cover_image);
    }

    public function test_vendor_can_view_verification_overview_with_history_and_apply_custom_months(): void
    {
        $owner = User::factory()->create(['role' => UserScope::VENDOR]);
        $showroom = Showroom::factory()->create(['user_id' => $owner->id]);

        ShowroomVerification::factory()->create([
            'showrooms_id' => $showroom->id,
            'month' => 1,
            'monthly_price' => 1500,
            'total_amount' => 1500,
            'status' => VerificationStatus::APPROVED,
            'start_at' => now()->subMonths(3),
            'end_at' => now()->subMonths(2),
        ]);

        // Apply with custom duration (5 months)
        $this->actingAs($owner, 'web')
            ->postJson(route('vendor.showroom.verification.apply'), ['month' => 5])
            ->assertCreated()
            ->assertJsonPath('data.month', 5)
            ->assertJsonPath('data.totalAmount', 7500);

        $overview = $this->actingAs($owner, 'web')
            ->getJson(route('vendor.showroom.verification'));

        $overview->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.isVerified', 0)
            ->assertJsonPath('data.monthlyPrice', 1500)
            ->assertJsonPath('data.current.month', 5)
            ->assertJsonPath('data.totalPaidAmount', 1500)
            ->assertJsonCount(2, 'data.history');
    }
}
