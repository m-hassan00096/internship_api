<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\PackageStatus;
use App\Enums\PromotionStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoomAvailabilityStatus;
use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Enums\VerificationStatus;
use App\Models\BusinessType;
use App\Models\Category;
use App\Models\Package;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\Room;
use App\Models\Showroom;
use App\Models\ShowroomContract;
use App\Models\User;
use App\Models\VendorRegistration;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DashboardGapEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        setPermissionsTeamId(1);
        $this->admin = User::factory()->create([
            'role' => UserScope::ADMIN,
            'user_active' => UserActive::ACTIVE,
        ]);
        $this->admin->assignRole('Super Admin');
    }

    public function test_admin_dashboard_supports_today_and_last_7_days_periods(): void
    {
        $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.dashboard', ['period' => 'today']))
            ->assertOk()
            ->assertJsonPath('data.period.key', 'today')
            ->assertJsonPath('data.period.startDate', now()->toDateString());

        $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.dashboard', ['period' => 'last_7_days']))
            ->assertOk()
            ->assertJsonPath('data.period.key', 'last_7_days')
            ->assertJsonPath('data.period.startDate', now()->subDays(6)->toDateString());
    }

    public function test_admin_can_delete_client_user_and_revoke_tokens(): void
    {
        $client = User::factory()->create([
            'role' => UserScope::CLIENT,
            'user_active' => UserActive::ACTIVE,
        ]);
        $client->createToken('mobile');

        $vendor = User::factory()->create(['role' => UserScope::VENDOR]);

        $this->deleteJson(route('admin.users.destroy', $client->id))->assertUnauthorized();

        $this->actingAs($vendor, 'web')
            ->deleteJson(route('admin.users.destroy', $client->id))
            ->assertForbidden();

        $moderator = User::factory()->create([
            'role' => UserScope::ADMIN,
            'user_active' => UserActive::ACTIVE,
        ]);
        $moderator->assignRole('Moderator');

        $this->actingAs($moderator, 'web')
            ->deleteJson(route('admin.users.destroy', $client->id))
            ->assertForbidden();

        $this->actingAs($moderator, 'web')
            ->getJson(route('admin.commercial-accounts.index'))
            ->assertForbidden();

        // Cannot delete non-client via admin.users.destroy
        $this->actingAs($this->admin, 'web')
            ->deleteJson(route('admin.users.destroy', $vendor->id))
            ->assertNotFound();

        $this->actingAs($this->admin, 'web')
            ->deleteJson(route('admin.users.destroy', $client->id))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted('users', ['id' => $client->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_vendor_registrations_support_8_statuses_kpis_filters_and_setup_wizard(): void
    {
        Mail::fake();

        $typeA = BusinessType::factory()->create(['is_active' => true]);
        $typeB = BusinessType::factory()->create(['is_active' => true]);

        $reg1 = VendorRegistration::factory()->create([
            'business_type_id' => $typeA->id,
            'status' => RegistrationStatus::NEW,
            'vendor_name' => 'معرض النيل للأثاث',
            'email' => 'nile@showroom.com',
            'phone' => '01090000001',
        ]);
        $reg2 = VendorRegistration::factory()->create([
            'business_type_id' => $typeB->id,
            'status' => RegistrationStatus::NEW,
            'vendor_name' => 'معرض القصر الحديث',
            'email' => 'palace@showroom.com',
            'phone' => '01090000002',
        ]);

        // Transition reg2 through extended statuses (CONTACTED -> QUALIFIED -> AWAITING_AGREEMENT)
        $this->actingAs($this->admin, 'web')
            ->patchJson(route('admin.vendor-registrations.change-status', $reg2->id), [
                'status' => RegistrationStatus::CONTACTED->value,
                'notes' => 'تم التواصل الهاتفي',
            ])->assertOk();

        $this->actingAs($this->admin, 'web')
            ->patchJson(route('admin.vendor-registrations.change-status', $reg2->id), [
                'status' => RegistrationStatus::AWAITING_AGREEMENT->value,
            ])->assertOk();

        // Index returns KPIs, 8 status options, and supports businessTypeId & sortBy
        $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.vendor-registrations.index', [
                'businessTypeId' => $typeB->id,
                'sortBy' => 'oldest',
            ]))
            ->assertOk()
            ->assertJsonPath('data.kpis.total', 2)
            ->assertJsonPath('data.kpis.new', 1)
            ->assertJsonPath('data.kpis.awaitingAgreement', 1)
            ->assertJsonCount(8, 'data.filters.statuses')
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $reg2->id);

        // Setup wizard atomically approves + creates showroom + branch + contract + verification
        $setupResponse = $this->actingAs($this->admin, 'web')
            ->postJson(route('admin.vendor-registrations.setup', $reg1->id), [
                'name' => 'معرض النيل الرئيسي',
                'bio' => 'معرض متخصص في الأثاث المودرن',
                'branch' => [
                    'name' => 'الفرع الرئيسي - مدينة نصر',
                    'city' => 'القاهرة',
                    'address' => 'شارع مكرم عبيد',
                ],
                'contract' => [
                    'startedAt' => now()->toDateString(),
                    'endAt' => now()->addYear()->toDateString(),
                    'amount' => 15000,
                    'maxRooms' => 30,
                    'maxPackages' => 8,
                ],
                'verification' => [
                    'month' => 6,
                    'monthlyPrice' => 500,
                    'status' => VerificationStatus::APPROVED->value,
                ],
                'notes' => 'تم التجهيز الكامل',
            ]);

        $setupResponse->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status.value', RegistrationStatus::APPROVED->value)
            ->assertJsonPath('data.showroom.name', 'معرض النيل الرئيسي')
            ->assertJsonPath('data.showroom.activeContract.maxRooms', 30)
            ->assertJsonPath('data.showroom.activeVerification.totalAmount', 3000);

        $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.vendor-registrations.show', $reg1->id))
            ->assertOk()
            ->assertJsonPath('data.showroom.name', 'معرض النيل الرئيسي')
            ->assertJsonPath('data.showroom.branchesCount', 1);
    }

    public function test_admin_can_list_commercial_accounts_and_update_limits(): void
    {
        $showroom = Showroom::factory()->create(['name' => 'Track Atelier', 'status' => ShowroomStatus::ACTIVE]);
        ShowroomContract::factory()->create([
            'showrooms_id' => $showroom->id,
            'status' => ContractStatus::ACTIVE,
            'started_at' => now()->subMonth(),
            'end_at' => now()->addDays(15),
            'amount' => 24000,
            'max_rooms' => 10,
            'max_packages' => 5,
        ]);
        Room::factory()->count(8)->published()->create(['showrooms_id' => $showroom->id]);

        $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.commercial-accounts.index', ['limitStatus' => 'near_limit']))
            ->assertOk()
            ->assertJsonPath('data.kpis.totalAccounts', 1)
            ->assertJsonPath('data.kpis.nearLimitAccounts', 1)
            ->assertJsonPath('data.kpis.expiringSoon', 1)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.usage.rooms.used', 8)
            ->assertJsonPath('data.items.0.usage.rooms.max', 10)
            ->assertJsonPath('data.items.0.usage.rooms.percentage', 80);

        $this->actingAs($this->admin, 'web')
            ->patchJson(route('admin.commercial-accounts.limits.update', $showroom->id), [
                'maxRooms' => 50,
                'maxPackages' => 20,
            ])
            ->assertOk()
            ->assertJsonPath('data.activeContract.maxRooms', 50)
            ->assertJsonPath('data.activeContract.maxPackages', 20);
    }

    public function test_admin_can_view_analytics_and_export_csv(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $showroom = Showroom::factory()->create(['status' => ShowroomStatus::ACTIVE]);
        $room = Room::factory()->published()->create(['showrooms_id' => $showroom->id, 'category_id' => $category->id]);

        Review::factory()->create([
            'showrooms_id' => $showroom->id,
            'reviewable_type' => 'room',
            'reviewable_id' => $room->id,
            'rating' => 5,
            'status' => ReviewStatus::APPROVED,
        ]);

        $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.analytics.index', ['period' => 'last_7_days']))
            ->assertOk()
            ->assertJsonPath('data.period.key', 'last_7_days')
            ->assertJsonPath('data.platformTotals.publishedRoomsCount', 1)
            ->assertJsonPath('data.reviewsAnalytics.approved', 1)
            ->assertJsonCount(8, 'data.registrationFunnel')
            ->assertJsonPath('data.topShowrooms.0.id', $showroom->id);

        $export = $this->actingAs($this->admin, 'web')
            ->get(route('admin.analytics.export'));

        $export->assertOk();
        $this->assertStringContainsString('text/csv', (string) $export->headers->get('Content-Type'));
        $this->assertStringContainsString($showroom->name, $export->streamedContent());
    }

    public function test_vendor_can_access_analytics_contract_usage_available_permissions_and_package_category_filter(): void
    {
        $vendor = User::factory()->create([
            'role' => UserScope::VENDOR,
            'manager_id' => null,
            'user_active' => UserActive::ACTIVE,
        ]);
        $showroom = Showroom::factory()->create(['user_id' => $vendor->id, 'status' => ShowroomStatus::ACTIVE]);
        ShowroomContract::factory()->create([
            'showrooms_id' => $showroom->id,
            'status' => ContractStatus::ACTIVE,
            'started_at' => now()->subMonth(),
            'end_at' => now()->addMonths(6),
            'max_rooms' => 20,
            'max_packages' => 10,
        ]);

        $cat1 = Category::factory()->create(['is_active' => true]);
        $cat2 = Category::factory()->create(['is_active' => true]);

        $room1 = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $cat1->id,
            'availability_status' => RoomAvailabilityStatus::AVAILABLE,
            'price' => 40000,
        ]);
        $room2 = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $cat2->id,
            'availability_status' => RoomAvailabilityStatus::AVAILABLE,
            'price' => 30000,
        ]);

        $pkg1 = Package::factory()->create(['showrooms_id' => $showroom->id, 'status' => PackageStatus::PUBLISHED]);
        $pkg1->rooms()->attach($room1->id);

        $pkg2 = Package::factory()->create(['showrooms_id' => $showroom->id, 'status' => PackageStatus::PUBLISHED]);
        $pkg2->rooms()->attach($room2->id);

        Promotion::factory()->active()->create([
            'showrooms_id' => $showroom->id,
            'promotable_type' => 'room',
            'promotable_id' => $room1->id,
            'created_by' => $vendor->id,
            'total_amount' => 1400,
        ]);

        // Vendor Analytics
        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.analytics', ['period' => 'today']))
            ->assertOk()
            ->assertJsonPath('data.period.key', 'today')
            ->assertJsonPath('data.quota.rooms.used', 2)
            ->assertJsonPath('data.quota.rooms.max', 20)
            ->assertJsonPath('data.catalogSummary.roomsTotal', 2)
            ->assertJsonPath('data.promotionsAnalytics.activeCount', 1);

        // Vendor Contract & Usage page
        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.showroom.contracts'))
            ->assertOk()
            ->assertJsonPath('data.usage.rooms.used', 2)
            ->assertJsonPath('data.usage.rooms.max', 20)
            ->assertJsonPath('data.usage.packages.used', 2)
            ->assertJsonPath('data.usage.packages.max', 10)
            ->assertJsonCount(1, 'data.history');

        // Vendor available permissions for role creation
        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.roles.permissions'))
            ->assertOk()
            ->assertJsonCount(7, 'data.modules');

        // Vendor packages categoryId filter
        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.packages.index', ['categoryId' => $cat1->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $pkg1->id);
    }
}
