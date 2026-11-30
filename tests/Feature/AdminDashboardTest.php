<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\PromotionStatus;
use App\Enums\UserScope;
use App\Enums\VerificationStatus;
use App\Models\Package;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\Room;
use App\Models\Showroom;
use App\Models\ShowroomBranch;
use App\Models\ShowroomContract;
use App\Models\ShowroomVerification;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        setPermissionsTeamId(1);
        $this->admin = User::factory()->create(['role' => UserScope::ADMIN]);
        $this->admin->assignRole('Super Admin');
    }

    public function test_unauthenticated_user_cannot_access_dashboard(): void
    {
        $this->getJson(route('admin.dashboard'))->assertUnauthorized();
    }

    public function test_non_admin_cannot_access_dashboard(): void
    {
        $vendor = User::factory()->create(['role' => UserScope::VENDOR]);
        $client = User::factory()->create(['role' => UserScope::CLIENT]);

        $this->actingAs($vendor, 'web')
            ->getJson(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($client, 'web')
            ->getJson(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_without_view_reports_permission_cannot_access_dashboard(): void
    {
        $plainAdmin = User::factory()->create(['role' => UserScope::ADMIN]);

        $this->actingAs($plainAdmin, 'web')
            ->getJson(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_can_get_dashboard_with_default_this_month_period(): void
    {
        // 1. Create test data for summary
        User::factory()->create([
            'role' => UserScope::CLIENT,
            'created_at' => now(),
        ]);

        $showroom = Showroom::factory()->create([
            'name' => 'معرض النخبة',
            'created_at' => now(),
        ]);

        ShowroomBranch::factory()->create([
            'showrooms_id' => $showroom->id,
            'city' => 'القاهرة الجديدة',
            'is_main' => true,
        ]);

        Room::factory()->create([
            'showrooms_id' => $showroom->id,
            'created_at' => now(),
        ]);

        Package::factory()->create([
            'showrooms_id' => $showroom->id,
            'created_at' => now(),
        ]);

        Review::factory()->create([
            'showrooms_id' => $showroom->id,
            'created_at' => now(),
        ]);

        Promotion::factory()->create([
            'showrooms_id' => $showroom->id,
            'starts_at' => now(),
            'total_amount' => 5000,
            'status' => PromotionStatus::ACTIVE,
        ]);

        ShowroomContract::factory()->create([
            'showrooms_id' => $showroom->id,
            'contract_number' => 'CNT-2026-0001',
            'started_at' => now()->subMonth(),
            'end_at' => now()->addDays(15),
            'amount' => 50000,
            'status' => ContractStatus::ACTIVE,
        ]);

        ShowroomVerification::factory()->create([
            'showrooms_id' => $showroom->id,
            'total_amount' => 3000,
            'status' => VerificationStatus::APPROVED,
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.dashboard'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.period.key', 'this_month')
            ->assertJsonStructure([
                'success',
                'data' => [
                    'period' => [
                        'key',
                        'startDate',
                        'endDate',
                        'previousStartDate',
                        'previousEndDate',
                    ],
                    'summary' => [
                        'newUsers' => ['value', 'previousValue', 'growthPercentage', 'growthCount', 'trend'],
                        'newShowrooms',
                        'publishedRooms',
                        'publishedPackages',
                        'publishedReviews',
                        'startedPromotions',
                    ],
                    'activityChart',
                    'commercial' => [
                        'totalContractsValue',
                        'activeContractsCount',
                        'verificationServicesValue',
                        'verificationRequestsCount',
                        'promotionsValue',
                        'promotionsCount',
                        'expiringContractsCount',
                    ],
                    'topShowrooms',
                    'expiringContracts',
                ],
            ]);

        $this->assertGreaterThanOrEqual(1, $response->json('data.summary.newUsers.value'));
        $this->assertGreaterThanOrEqual(1, $response->json('data.summary.newShowrooms.value'));
        $this->assertCount(4, $response->json('data.activityChart'));
        $this->assertEquals(50000, $response->json('data.commercial.totalContractsValue'));
        $this->assertEquals(3000, $response->json('data.commercial.verificationServicesValue'));
        $this->assertNotEmpty($response->json('data.topShowrooms'));
        $this->assertSame('معرض النخبة', $response->json('data.topShowrooms.0.name'));
        $this->assertSame('القاهرة الجديدة', $response->json('data.topShowrooms.0.city'));
        $this->assertCount(1, $response->json('data.expiringContracts'));
        $this->assertSame('CNT-2026-0001', $response->json('data.expiringContracts.0.contractNumber'));
        $this->assertSame(15, $response->json('data.expiringContracts.0.daysRemaining'));
        $this->assertSame(__('admin/dashboard.days_remaining', ['days' => 15]), $response->json('data.expiringContracts.0.remainingText'));
        $this->assertSame('expiring_soon', $response->json('data.expiringContracts.0.status.key'));
    }

    public function test_admin_can_filter_dashboard_by_preset_or_custom_dates(): void
    {
        $response = $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.dashboard', [
                'period' => 'custom',
                'startDate' => '2026-05-01',
                'endDate' => '2026-05-31',
            ]));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.period.key', 'custom')
            ->assertJsonPath('data.period.startDate', '2026-05-01')
            ->assertJsonPath('data.period.endDate', '2026-05-31');
    }

    public function test_custom_period_validates_dates(): void
    {
        $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.dashboard', ['period' => 'custom']))
            ->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.dashboard', [
                'period' => 'custom',
                'startDate' => '2026-06-15',
                'endDate' => '2026-06-01',
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('success', false);
    }
}
