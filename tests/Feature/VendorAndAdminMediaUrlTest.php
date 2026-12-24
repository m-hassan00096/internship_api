<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\PackageStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Models\BusinessType;
use App\Models\Category;
use App\Models\Package;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\Room;
use App\Models\RoomComponent;
use App\Models\RoomImage;
use App\Models\Showroom;
use App\Models\ShowroomContract;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorAndAdminMediaUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_endpoints_return_absolute_media_urls(): void
    {
        $vendor = User::factory()->create([
            'role' => UserScope::VENDOR,
            'manager_id' => null,
            'avatar' => 'avatars/vendor.png',
            'user_active' => UserActive::ACTIVE,
        ]);

        $showroom = Showroom::factory()->create([
            'user_id' => $vendor->id,
            'logo' => 'showrooms/logo.png',
            'cover_image' => 'showrooms/cover.png',
            'status' => ShowroomStatus::ACTIVE,
        ]);

        ShowroomContract::factory()->create([
            'showrooms_id' => $showroom->id,
            'status' => ContractStatus::ACTIVE,
            'started_at' => now()->subMonth(),
            'end_at' => now()->addYear(),
            'max_rooms' => 10,
            'max_packages' => 10,
            'contract_file' => 'contracts/vendor-contract.pdf',
        ]);

        $category = Category::factory()->create([
            'image_path' => 'categories/bedroom.png',
            'is_active' => true,
        ]);

        $tag = Tag::factory()->create([
            'image_path' => 'tags/modern.png',
            'is_active' => true,
        ]);

        $room = Room::factory()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'status' => RoomStatus::PUBLISHED,
        ]);
        $room->tags()->attach($tag->id);

        RoomImage::factory()->create([
            'rooms_id' => $room->id,
            'image_path' => 'rooms/4/primary.png',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        RoomComponent::create([
            'rooms_id' => $room->id,
            'name' => 'سرير كينج',
            'quantity' => 1,
            'image_path' => 'components/bed.png',
            'sort_order' => 0,
        ]);

        $package = Package::factory()->create([
            'showrooms_id' => $showroom->id,
            'image_path' => 'packages/pkg.png',
            'status' => PackageStatus::PUBLISHED,
        ]);
        $package->rooms()->attach($room->id);

        Promotion::factory()->active()->create([
            'showrooms_id' => $showroom->id,
            'promotable_type' => 'room',
            'promotable_id' => $room->id,
            'created_by' => $vendor->id,
        ]);

        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.rooms.index'))
            ->assertOk()
            ->assertJsonPath('data.items.0.image', url('/storage/rooms/4/primary.png'));

        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.rooms.show', ['room' => $room->id]))
            ->assertOk()
            ->assertJsonPath('data.primaryImage.url', url('/storage/rooms/4/primary.png'))
            ->assertJsonPath('data.images.0.url', url('/storage/rooms/4/primary.png'))
            ->assertJsonPath('data.components.0.imageUrl', url('/storage/components/bed.png'))
            ->assertJsonPath('data.tags.0.image', url('/storage/tags/modern.png'));

        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.packages.index'))
            ->assertOk()
            ->assertJsonPath('data.items.0.image', url('/storage/packages/pkg.png'));

        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.packages.show', ['package' => $package->id]))
            ->assertOk()
            ->assertJsonPath('data.image', url('/storage/packages/pkg.png'))
            ->assertJsonPath('data.rooms.0.primaryImage', url('/storage/rooms/4/primary.png'));

        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.showroom.show'))
            ->assertOk()
            ->assertJsonPath('data.logo', url('/storage/showrooms/logo.png'))
            ->assertJsonPath('data.coverImage', url('/storage/showrooms/cover.png'));

        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.showroom.contract'))
            ->assertOk()
            ->assertJsonPath('data.contractFile', url('/storage/contracts/vendor-contract.pdf'));

        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.categories.index'))
            ->assertOk()
            ->assertJsonPath('data.0.image', url('/storage/categories/bedroom.png'));

        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.tags.index'))
            ->assertOk()
            ->assertJsonPath('data.0.image', url('/storage/tags/modern.png'));

        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.team.index'))
            ->assertOk()
            ->assertJsonPath('data.items.0.avatar', url('/storage/avatars/vendor.png'));

        $this->actingAs($vendor, 'web')
            ->getJson(route('vendor.promotions.index'))
            ->assertOk()
            ->assertJsonPath('data.items.0.promotable.image', url('/storage/rooms/4/primary.png'));
    }

    public function test_admin_endpoints_return_absolute_media_urls(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        setPermissionsTeamId(1);

        $admin = User::factory()->create([
            'role' => UserScope::ADMIN,
            'avatar' => 'avatars/admin.png',
            'user_active' => UserActive::ACTIVE,
        ]);
        $admin->assignRole('Super Admin');

        $client = User::factory()->create([
            'role' => UserScope::CLIENT,
            'avatar' => 'avatars/client.png',
            'user_active' => UserActive::ACTIVE,
        ]);

        $category = Category::factory()->create([
            'image_path' => 'categories/admin-cat.png',
            'is_active' => true,
        ]);

        $tag = Tag::factory()->create([
            'image_path' => 'tags/admin-tag.png',
            'is_active' => true,
        ]);

        $businessType = BusinessType::factory()->create();

        $vendorOwner = User::factory()->create([
            'role' => UserScope::VENDOR,
            'user_active' => UserActive::ACTIVE,
        ]);

        $showroom = Showroom::factory()->create([
            'user_id' => $vendorOwner->id,
            'business_type_id' => $businessType->id,
            'logo' => 'showrooms/admin-logo.png',
            'status' => ShowroomStatus::ACTIVE,
        ]);

        ShowroomContract::factory()->create([
            'showrooms_id' => $showroom->id,
            'status' => ContractStatus::ACTIVE,
            'started_at' => now()->subMonth(),
            'end_at' => now()->addYear(),
            'max_rooms' => 20,
            'max_packages' => 10,
            'contract_file' => 'contracts/admin-contract.pdf',
        ]);

        $room = Room::factory()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'status' => RoomStatus::PUBLISHED,
        ]);

        RoomImage::factory()->create([
            'rooms_id' => $room->id,
            'image_path' => 'rooms/9/pic.png',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $package = Package::factory()->create([
            'showrooms_id' => $showroom->id,
            'image_path' => 'packages/admin-pkg.png',
            'status' => PackageStatus::PUBLISHED,
        ]);
        $package->rooms()->attach($room->id);

        $review = Review::factory()->create([
            'user_id' => $client->id,
            'showrooms_id' => $showroom->id,
            'reviewable_type' => 'room',
            'reviewable_id' => $room->id,
            'status' => ReviewStatus::APPROVED,
        ]);

        Promotion::factory()->active()->create([
            'showrooms_id' => $showroom->id,
            'promotable_type' => 'room',
            'promotable_id' => $room->id,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin, 'web')
            ->getJson(route('admin.categories.show', $category->id))
            ->assertOk()
            ->assertJsonPath('data.image', url('/storage/categories/admin-cat.png'));

        $this->actingAs($admin, 'web')
            ->getJson(route('admin.tags.show', $tag->id))
            ->assertOk()
            ->assertJsonPath('data.image', url('/storage/tags/admin-tag.png'));

        $this->actingAs($admin, 'web')
            ->getJson(route('admin.showrooms.index'))
            ->assertOk()
            ->assertJsonPath('data.items.0.logo', url('/storage/showrooms/admin-logo.png'));

        $this->actingAs($admin, 'web')
            ->getJson(route('admin.showrooms.show', $showroom->id))
            ->assertOk()
            ->assertJsonPath('data.logo', url('/storage/showrooms/admin-logo.png'));

        $this->actingAs($admin, 'web')
            ->getJson(route('admin.showrooms.rooms', $showroom->id))
            ->assertOk()
            ->assertJsonPath('data.items.0.image', url('/storage/rooms/9/pic.png'));

        $this->actingAs($admin, 'web')
            ->getJson(route('admin.showrooms.packages', $showroom->id))
            ->assertOk()
            ->assertJsonPath('data.items.0.image', url('/storage/packages/admin-pkg.png'));

        $this->actingAs($admin, 'web')
            ->getJson(route('admin.showrooms.contracts', $showroom->id))
            ->assertOk()
            ->assertJsonPath('data.activeContract.contractFile', url('/storage/contracts/admin-contract.pdf'));

        $this->actingAs($admin, 'web')
            ->getJson(route('admin.showrooms.contracts.history', $showroom->id))
            ->assertOk()
            ->assertJsonPath('data.0.contractFile', url('/storage/contracts/admin-contract.pdf'));

        $this->actingAs($admin, 'web')
            ->getJson(route('admin.reviews.show', $review->id))
            ->assertOk()
            ->assertJsonPath('data.customer.avatar', url('/storage/avatars/client.png'))
            ->assertJsonPath('data.target.image', url('/storage/rooms/9/pic.png'))
            ->assertJsonPath('data.showroom.logo', url('/storage/showrooms/admin-logo.png'));

        $this->actingAs($admin, 'web')
            ->getJson(route('admin.users.index', ['search' => $client->email]))
            ->assertOk()
            ->assertJsonPath('data.items.0.avatar', url('/storage/avatars/client.png'));

        $this->actingAs($admin, 'web')
            ->getJson(route('admin.users.show', $client->id))
            ->assertOk()
            ->assertJsonPath('data.avatar', url('/storage/avatars/client.png'));

        $this->actingAs($admin, 'web')
            ->getJson(route('admin.staff.show', $admin->id))
            ->assertOk()
            ->assertJsonPath('data.avatar', url('/storage/avatars/admin.png'));

        $this->actingAs($admin, 'web')
            ->getJson(route('admin.promotions.active'))
            ->assertOk()
            ->assertJsonPath('data.items.0.content.image', url('/storage/rooms/9/pic.png'));
    }
}
