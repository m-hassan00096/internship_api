<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\PackageStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Models\Category;
use App\Models\Package;
use App\Models\Review;
use App\Models\Room;
use App\Models\RoomComponent;
use App\Models\Showroom;
use App\Models\ShowroomContract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VendorDashboardAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_dashboard_returns_showroom_overview_and_enforces_scope(): void
    {
        $this->getJson(route('vendor.dashboard'))->assertUnauthorized();

        $client = User::factory()->create(['role' => UserScope::CLIENT]);
        $this->actingAs($client, 'web')
            ->getJson(route('vendor.dashboard'))
            ->assertForbidden();

        $vendor = User::factory()->create([
            'role' => UserScope::VENDOR,
            'user_active' => UserActive::ACTIVE,
        ]);

        $showroom = Showroom::factory()->create([
            'user_id' => $vendor->id,
            'name' => 'Track Atelier',
            'status' => ShowroomStatus::ACTIVE,
        ]);

        ShowroomContract::create([
            'showrooms_id' => $showroom->id,
            'contract_number' => 'CTR-2026-001',
            'started_at' => now()->subMonth()->toDateString(),
            'end_at' => now()->addMonths(11)->toDateString(),
            'amount' => 15000,
            'max_rooms' => 10,
            'max_packages' => 5,
            'status' => ContractStatus::ACTIVE,
        ]);

        $category = Category::factory()->create(['is_active' => true]);

        $publishedRoom = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'name' => 'غرفة ميلانو',
            'price' => 80000,
        ]);
        Room::factory()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'status' => RoomStatus::DRAFT,
        ]);

        Package::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'status' => PackageStatus::PUBLISHED,
        ]);

        Review::create([
            'user_id' => $client->id,
            'showrooms_id' => $showroom->id,
            'reviewable_type' => 'room',
            'reviewable_id' => $publishedRoom->id,
            'rating' => 5,
            'comment' => 'ممتازة جداً',
            'status' => ReviewStatus::APPROVED,
        ]);

        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.dashboard'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.showroom.id', $showroom->id)
            ->assertJsonPath('data.contract.contractNumber', 'CTR-2026-001')
            ->assertJsonPath('data.quota.rooms.used', 2)
            ->assertJsonPath('data.quota.rooms.max', 10)
            ->assertJsonPath('data.quota.rooms.remaining', 8)
            ->assertJsonPath('data.quota.packages.used', 1)
            ->assertJsonPath('data.quota.packages.max', 5)
            ->assertJsonPath('data.summary.rooms.total', 2)
            ->assertJsonPath('data.summary.rooms.published', 1)
            ->assertJsonPath('data.summary.rooms.draft', 1)
            ->assertJsonPath('data.summary.reviews.totalApproved', 1)
            ->assertJsonPath('data.summary.reviews.averageRating', 5)
            ->assertJsonPath('data.summary.reviews.unreplied', 1)
            ->assertJsonCount(2, 'data.recentRooms')
            ->assertJsonCount(1, 'data.recentReviews');
    }

    public function test_vendor_and_admin_file_upload_update_routes_accept_post_method(): void
    {
        Storage::fake('public');

        $vendor = User::factory()->create([
            'role' => UserScope::VENDOR,
            'user_active' => UserActive::ACTIVE,
        ]);
        $showroom = Showroom::factory()->create([
            'user_id' => $vendor->id,
            'status' => ShowroomStatus::ACTIVE,
        ]);
        $category = Category::factory()->create(['is_active' => true]);
        $room = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
        ]);
        $component = RoomComponent::factory()->create(['rooms_id' => $room->id, 'name' => 'سرير']);
        $package = Package::factory()->create(['showrooms_id' => $showroom->id]);

        setPermissionsTeamId($vendor->id);
        Role::findOrCreate('Manager', 'web');
        $member = User::factory()->create([
            'role' => UserScope::VENDOR,
            'manager_id' => $vendor->id,
            'user_active' => UserActive::ACTIVE,
        ]);

        $pngBytes = file_get_contents(database_path('seeders/assets/track-logo.png'));
        $jpgBytes = file_get_contents(database_path('seeders/assets/bedroom.jpg'));

        // 1. Showroom profile logo & coverImage via POST
        $this->actingAs($vendor, 'web')
            ->post(route('vendor.showroom.update'), [
                'name' => 'Updated Showroom',
                'logo' => UploadedFile::fake()->createWithContent('logo.png', $pngBytes),
                'coverImage' => UploadedFile::fake()->createWithContent('cover.jpg', $jpgBytes),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Showroom');

        $this->assertNotNull($showroom->fresh()->logo);
        $this->assertNotNull($showroom->fresh()->cover_image);

        // 2. Room component image via POST
        $this->actingAs($vendor, 'web')
            ->post(route('vendor.rooms.components.update', ['room' => $room->id, 'component' => $component->id]), [
                'name' => 'سرير محدث',
                'image' => UploadedFile::fake()->createWithContent('component.jpg', $jpgBytes),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.name', 'سرير محدث');

        $this->assertNotNull($component->fresh()->image_path);

        // 3. Package image via POST
        $this->actingAs($vendor, 'web')
            ->post(route('vendor.packages.update', ['package' => $package->id]), [
                'name' => 'باقة محدثة',
                'image' => UploadedFile::fake()->createWithContent('package.jpg', $jpgBytes),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.name', 'باقة محدثة');

        $this->assertNotNull($package->fresh()->image_path);

        // 4. Team member avatar via POST
        $this->actingAs($vendor, 'web')
            ->post(route('vendor.team.update', ['member' => $member->id]), [
                'name' => 'موظف محدث',
                'avatar' => UploadedFile::fake()->createWithContent('avatar.jpg', $jpgBytes),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $this->assertNotNull($member->fresh()->avatar);

        // 5. Admin category image via POST
        $admin = User::factory()->create([
            'role' => UserScope::ADMIN,
            'user_active' => UserActive::ACTIVE,
        ]);
        $this->actingAs($admin, 'web')
            ->post(route('admin.categories.update', ['id' => $category->id]), [
                'image' => UploadedFile::fake()->createWithContent('category.jpg', $jpgBytes),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $this->assertNotNull($category->fresh()->image_path);
    }

    public function test_vendor_and_admin_can_export_filtered_reviews_as_csv(): void
    {
        $vendor = User::factory()->create(['role' => UserScope::VENDOR]);
        $otherVendor = User::factory()->create(['role' => UserScope::VENDOR]);
        $admin = User::factory()->create(['role' => UserScope::ADMIN]);
        $client = User::factory()->create(['role' => UserScope::CLIENT, 'name' => 'أحمد علي']);

        $showroom = Showroom::factory()->create(['user_id' => $vendor->id, 'name' => 'معرض النخبة']);
        $otherShowroom = Showroom::factory()->create(['user_id' => $otherVendor->id, 'name' => 'معرض آخر']);

        Review::create([
            'user_id' => $client->id,
            'showrooms_id' => $showroom->id,
            'reviewable_type' => 'showroom',
            'reviewable_id' => $showroom->id,
            'rating' => 5,
            'comment' => '=SUM(A1) ممتاز',
            'status' => ReviewStatus::APPROVED,
        ]);
        Review::create([
            'user_id' => $client->id,
            'showrooms_id' => $otherShowroom->id,
            'reviewable_type' => 'showroom',
            'reviewable_id' => $otherShowroom->id,
            'rating' => 2,
            'comment' => 'تقييم لمعرض آخر',
            'status' => ReviewStatus::APPROVED,
        ]);

        // Vendor export includes only own showroom reviews and neutralizes CSV formula
        $vendorResponse = $this->actingAs($vendor, 'web')
            ->get(route('vendor.reviews.export', ['rating' => '5']));

        $vendorResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $vendorResponse->headers->get('Content-Type'));
        $vendorCsv = $vendorResponse->streamedContent();
        $this->assertStringContainsString("'=SUM(A1) ممتاز", $vendorCsv);
        $this->assertStringNotContainsString('تقييم لمعرض آخر', $vendorCsv);

        // Non-admin cannot call admin export
        $this->actingAs($vendor, 'web')
            ->getJson(route('admin.reviews.export'))
            ->assertForbidden();

        // Admin export returns matching reviews across showrooms
        $adminResponse = $this->actingAs($admin, 'web')
            ->get(route('admin.reviews.export', ['rating' => 2]));

        $adminResponse->assertOk();
        $adminCsv = $adminResponse->streamedContent();
        $this->assertStringContainsString('معرض آخر', $adminCsv);
        $this->assertStringNotContainsString('معرض النخبة', $adminCsv);
    }
}
