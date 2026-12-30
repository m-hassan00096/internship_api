<?php

namespace Tests\Feature;

use App\Enums\DiscountType;
use App\Enums\PackageStatus;
use App\Enums\PromotionStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoomAvailabilityStatus;
use App\Enums\RoomStatus;
use App\Enums\UserScope;
use App\Enums\VerificationStatus;
use App\Models\Category;
use App\Models\Package;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\Room;
use App\Models\RoomComponent;
use App\Models\RoomComponentAttribute;
use App\Models\RoomImage;
use App\Models\Showroom;
use App\Models\ShowroomBranch;
use App\Models\ShowroomVerification;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ClientRoomTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_list_published_rooms_with_sidebar_counts_and_default_pagination(): void
    {
        $bedrooms = Category::factory()->create([
            'name' => ['ar' => 'غرف نوم ماستر', 'en' => 'Master Bedrooms'],
            'slug' => 'master-bedrooms',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $dining = Category::factory()->create([
            'name' => ['ar' => 'غرف سفرة', 'en' => 'Dining Rooms'],
            'slug' => 'dining-rooms',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $modernTag = Tag::factory()->create([
            'name' => ['ar' => 'مودرن معاصر', 'en' => 'Modern Contemporary'],
            'slug' => 'modern',
            'is_active' => true,
        ]);

        $track = Showroom::factory()->create(['name' => 'Track Furniture Atelier', 'slug' => 'track-furniture']);
        ShowroomBranch::factory()->create([
            'showrooms_id' => $track->id,
            'city' => 'القاهرة',
            'address' => 'التجمع الخامس',
            'is_main' => true,
            'is_active' => true,
        ]);
        ShowroomVerification::factory()->create([
            'showrooms_id' => $track->id,
            'status' => VerificationStatus::APPROVED,
            'start_at' => now()->subDay(),
            'end_at' => now()->addMonth(),
        ]);

        $norhan = Showroom::factory()->create(['name' => 'Norhan Furniture', 'slug' => 'norhan-furniture']);
        ShowroomBranch::factory()->create([
            'showrooms_id' => $norhan->id,
            'city' => 'الإسكندرية',
            'address' => 'سموحة',
            'is_main' => true,
            'is_active' => true,
        ]);

        // Suspended showroom room + draft room must be excluded from catalog & counts
        $suspendedShowroom = Showroom::factory()->suspended()->create(['slug' => 'suspended-room-showroom']);
        Room::factory()->published()->create(['showrooms_id' => $suspendedShowroom->id, 'category_id' => $bedrooms->id]);
        Room::factory()->create(['showrooms_id' => $track->id, 'category_id' => $bedrooms->id, 'status' => RoomStatus::DRAFT]);

        // Promoted room with discount & review
        $milano = Room::factory()->published()->create([
            'showrooms_id' => $track->id,
            'category_id' => $bedrooms->id,
            'name' => 'غرفة نوم ميلانو كونسيبت',
            'sku' => 'TRK-MLN-2025',
            'price' => 110000,
            'discount_type' => DiscountType::FIXED,
            'discount_value' => 15000,
            'availability_status' => RoomAvailabilityStatus::AVAILABLE,
            'preparation_days' => 14,
            'warranty' => '10 سنوات',
        ]);
        $milano->tags()->attach($modernTag->id);
        RoomImage::query()->create(['rooms_id' => $milano->id, 'image_path' => 'rooms/milano-main.jpg', 'is_primary' => true, 'sort_order' => 1]);
        RoomComponent::query()->create(['rooms_id' => $milano->id, 'name' => 'سرير 180 × 200 سم', 'quantity' => 1, 'sort_order' => 1]);
        Promotion::factory()->create([
            'promotable_type' => 'room',
            'promotable_id' => $milano->id,
            'status' => PromotionStatus::ACTIVE,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addWeek(),
        ]);
        Review::factory()->create([
            'showrooms_id' => $track->id,
            'reviewable_type' => 'room',
            'reviewable_id' => $milano->id,
            'rating' => 5,
            'status' => ReviewStatus::APPROVED,
        ]);

        // 9 more published rooms to verify perPage = 9 pagination (total 10)
        Room::factory()->count(9)->published()->create([
            'showrooms_id' => $norhan->id,
            'category_id' => $dining->id,
            'availability_status' => RoomAvailabilityStatus::MADE_TO_ORDER,
        ]);

        $response = $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.rooms.index'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.totalShowroomsCount', 2)
            ->assertJsonPath('data.filters.totalRoomsCount', 10)
            ->assertJsonStructure(['data' => ['filters' => ['priceRange' => ['min', 'max']]]])
            ->assertJsonPath('data.pagination.perPage', 9)
            ->assertJsonPath('data.pagination.total', 10)
            ->assertJsonPath('data.pagination.lastPage', 2)
            ->assertJsonCount(9, 'data.items')
            ->assertJsonCount(2, 'data.filters.categories')
            ->assertJsonCount(1, 'data.filters.tags')
            ->assertJsonCount(2, 'data.filters.showrooms')
            ->assertJsonCount(2, 'data.filters.cities')
            ->assertJsonCount(2, 'data.filters.areas')
            ->assertJsonPath('data.filters.categories.0.roomsCount', 1)
            ->assertJsonPath('data.filters.categories.1.roomsCount', 9)
            ->assertJsonPath('data.items.0.id', $milano->id)
            ->assertJsonPath('data.items.0.isPromoted', 1)
            ->assertJsonPath('data.items.0.price', 110000)
            ->assertJsonPath('data.items.0.finalPrice', 95000)
            ->assertJsonPath('data.items.0.hasDiscount', 1)
            ->assertJsonPath('data.items.0.discountAmount', 15000)
            ->assertJsonPath('data.items.0.warranty', '10 سنوات')
            ->assertJsonPath('data.items.0.showroom.isVerified', 1)
            ->assertJsonPath('data.items.0.reviewsCount', 1)
            ->assertJsonPath('data.items.0.componentsSummary.0', 'سرير 180 × 200 سم')
            ->assertJsonPath('data.items.0.isSaved', 0);
    }

    public function test_rooms_catalog_supports_all_filters_including_final_price_material_and_sorting(): void
    {
        $bedrooms = Category::factory()->create(['is_active' => true]);
        $living = Category::factory()->create(['is_active' => true]);

        $modernTag = Tag::factory()->create(['is_active' => true, 'slug' => 'modern']);
        $classicTag = Tag::factory()->create(['is_active' => true, 'slug' => 'classic']);

        $cairoShowroom = Showroom::factory()->create(['name' => 'Cairo Studio']);
        ShowroomBranch::factory()->create([
            'showrooms_id' => $cairoShowroom->id,
            'city' => 'القاهرة',
            'address' => 'التجمع الخامس - شارع التسعين',
            'is_main' => true,
            'is_active' => true,
        ]);

        $gizaShowroom = Showroom::factory()->create(['name' => 'Giza Home']);
        ShowroomBranch::factory()->create([
            'showrooms_id' => $gizaShowroom->id,
            'city' => 'الجيزة',
            'address' => 'الشيخ زايد - أركان',
            'is_main' => true,
            'is_active' => true,
        ]);

        // Price 120000 with 20% discount => finalPrice = 96000
        $discountedRoom = Room::factory()->published()->create([
            'showrooms_id' => $cairoShowroom->id,
            'category_id' => $bedrooms->id,
            'name' => 'أستراليا ماستر',
            'sku' => 'AUS-01',
            'price' => 120000,
            'discount_type' => DiscountType::PERCENTAGE,
            'discount_value' => 20,
            'availability_status' => RoomAvailabilityStatus::AVAILABLE,
            'published_at' => now()->subDays(5),
        ]);
        $discountedRoom->tags()->attach($modernTag->id);
        $bedComp = RoomComponent::query()->create(['rooms_id' => $discountedRoom->id, 'name' => 'سرير كينج', 'quantity' => 1, 'sort_order' => 1]);
        RoomComponentAttribute::query()->create(['room_component_id' => $bedComp->id, 'name' => 'الخامة', 'value' => 'خشب زان أحمر روماني', 'unit' => null, 'sort_order' => 1]);

        // Price 105000 (no discount) => outside priceMax=100000
        $expensiveRoom = Room::factory()->published()->create([
            'showrooms_id' => $gizaShowroom->id,
            'category_id' => $living->id,
            'name' => 'كيوتو لايف',
            'sku' => 'KYO-99',
            'price' => 105000,
            'discount_type' => null,
            'discount_value' => null,
            'availability_status' => RoomAvailabilityStatus::MADE_TO_ORDER,
            'published_at' => now()->subDay(),
        ]);
        $expensiveRoom->tags()->attach($classicTag->id);

        Review::factory()->create(['showrooms_id' => $gizaShowroom->id, 'reviewable_type' => 'room', 'reviewable_id' => $expensiveRoom->id, 'rating' => 5, 'status' => ReviewStatus::APPROVED]);
        Review::factory()->create(['showrooms_id' => $cairoShowroom->id, 'reviewable_type' => 'room', 'reviewable_id' => $discountedRoom->id, 'rating' => 4, 'status' => ReviewStatus::APPROVED]);

        // Price range uses finalPrice (96000 fits [90000, 100000]; 105000 does not)
        $this->getJson(route('client.rooms.index', ['priceMin' => 90000, 'priceMax' => 100000]))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $discountedRoom->id);

        // Quick priceRange presets (50k_100k matches 96000, 100k_150k matches 105000)
        $this->getJson(route('client.rooms.index', ['priceRange' => '50k_100k']))
            ->assertOk()
            ->assertJsonPath('data.filters.priceRange.min', 96000)
            ->assertJsonPath('data.filters.priceRange.max', 105000)
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $discountedRoom->id);

        $this->getJson(route('client.rooms.index', ['priceRange' => '100k_150k']))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $expensiveRoom->id);

        // Search, categoryId, city, area, showroomIds, tagIds, material, availabilityStatus
        $this->getJson(route('client.rooms.index', ['search' => 'AUS-01']))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $discountedRoom->id);

        $this->getJson(route('client.rooms.index', [
            'categoryId' => $bedrooms->id,
            'city' => 'القاهرة',
            'area' => 'التجمع',
            'showroomIds' => "{$cairoShowroom->id}",
            'tagIds' => "{$modernTag->id}",
            'material' => 'زان أحمر',
            'availabilityStatus' => RoomAvailabilityStatus::AVAILABLE->value,
        ]))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $discountedRoom->id);

        // Sorting checks
        $this->getJson(route('client.rooms.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $discountedRoom->id);

        $this->getJson(route('client.rooms.index', ['sort' => 'price_desc']))
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $expensiveRoom->id);

        $this->getJson(route('client.rooms.index', ['sort' => 'rating_desc']))
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $expensiveRoom->id);

        $this->getJson(route('client.rooms.index', ['sort' => 'latest']))
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $expensiveRoom->id);
    }

    public function test_guest_can_view_room_details_with_full_specs_branches_packages_reviews_and_related_rooms(): void
    {
        $category = Category::factory()->create(['name' => ['ar' => 'غرف نوم', 'en' => 'Bedrooms'], 'is_active' => true]);
        $tag = Tag::factory()->create(['name' => ['ar' => 'مودرن', 'en' => 'Modern'], 'slug' => 'modern', 'is_active' => true]);

        $showroom = Showroom::factory()->create([
            'name' => 'Track Furniture Atelier',
            'slug' => 'track-atelier',
            'bio' => 'تصميم وتصنيع الأثاث المعماري',
        ]);
        ShowroomVerification::factory()->create([
            'showrooms_id' => $showroom->id,
            'status' => VerificationStatus::APPROVED,
            'start_at' => now()->subDay(),
            'end_at' => now()->addMonth(),
        ]);
        ShowroomBranch::factory()->create([
            'showrooms_id' => $showroom->id,
            'name' => 'صالة التجمع الخامس',
            'city' => 'القاهرة',
            'address' => 'شارع التسعين الشمالي',
            'is_main' => true,
            'is_active' => true,
        ]);
        ShowroomBranch::factory()->create([
            'showrooms_id' => $showroom->id,
            'name' => 'فرع مغلق',
            'city' => 'طنطا',
            'is_main' => false,
            'is_active' => false,
        ]);

        $room = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'name' => 'غرفة نوم ميلانو كونسيبت',
            'sku' => 'TRK-MLN-2025',
            'price' => 110000,
            'discount_type' => DiscountType::FIXED,
            'discount_value' => 15000,
            'preparation_days' => 14,
            'warranty' => '10 سنوات ضمان معتمد',
        ]);
        $room->tags()->attach($tag->id);

        RoomImage::query()->create(['rooms_id' => $room->id, 'image_path' => 'rooms/1.jpg', 'is_primary' => true, 'sort_order' => 1]);
        RoomImage::query()->create(['rooms_id' => $room->id, 'image_path' => 'rooms/2.jpg', 'is_primary' => false, 'sort_order' => 2]);

        $component = RoomComponent::query()->create([
            'rooms_id' => $room->id,
            'name' => 'دولاب ملابس 6 ضلف',
            'quantity' => 1,
            'image_path' => 'components/wardrobe.jpg',
            'description' => 'أبواب جرار زجاج بروفايل',
            'sort_order' => 1,
        ]);
        RoomComponentAttribute::query()->create([
            'room_component_id' => $component->id,
            'name' => 'الأبعاد',
            'value' => '280 × 240 × 65',
            'unit' => 'سم',
            'sort_order' => 1,
        ]);

        // Related room in same category + package linking the room
        $relatedRoom = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'name' => 'غرفة نوم لوغانو ماستر',
        ]);

        $publishedPackage = Package::factory()->create([
            'showrooms_id' => $showroom->id,
            'name' => 'باقة فيلا مودرن المتكاملة',
            'price' => 150000,
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now(),
        ]);
        $publishedPackage->rooms()->attach([$room->id => ['sort_order' => 1], $relatedRoom->id => ['sort_order' => 2]]);

        $draftPackage = Package::factory()->create([
            'showrooms_id' => $showroom->id,
            'status' => PackageStatus::DRAFT,
        ]);
        $draftPackage->rooms()->attach([$room->id => ['sort_order' => 1]]);

        // Approved room review + approved reply vs pending review & showroom review (excluded from room.reviews)
        $reviewer = User::factory()->create(['name' => 'طارق العسلي', 'role' => UserScope::CLIENT]);
        $approvedReview = Review::factory()->create([
            'user_id' => $reviewer->id,
            'showrooms_id' => $showroom->id,
            'reviewable_type' => 'room',
            'reviewable_id' => $room->id,
            'rating' => 5,
            'comment' => 'تفصيل الزجاج والميكانيزم ممتاز جدا.',
            'status' => ReviewStatus::APPROVED,
        ]);
        $owner = User::factory()->create(['role' => UserScope::VENDOR]);
        ReviewReply::query()->create([
            'reviews_id' => $approvedReview->id,
            'user_id' => $owner->id,
            'reply' => 'شكراً لثقتك يا فندم.',
            'status' => ReviewStatus::APPROVED,
        ]);

        Review::factory()->create([
            'showrooms_id' => $showroom->id,
            'reviewable_type' => 'room',
            'reviewable_id' => $room->id,
            'rating' => 1,
            'status' => ReviewStatus::PENDING,
        ]);
        Review::factory()->create([
            'showrooms_id' => $showroom->id,
            'reviewable_type' => 'showroom',
            'reviewable_id' => $showroom->id,
            'rating' => 4,
            'status' => ReviewStatus::APPROVED,
        ]);

        $response = $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.rooms.show', ['room' => $room->id]));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $room->id)
            ->assertJsonPath('data.sku', 'TRK-MLN-2025')
            ->assertJsonPath('data.price', 110000)
            ->assertJsonPath('data.finalPrice', 95000)
            ->assertJsonPath('data.hasDiscount', 1)
            ->assertJsonPath('data.discountAmount', 15000)
            ->assertJsonPath('data.isSaved', 0)
            ->assertJsonCount(2, 'data.images')
            ->assertJsonPath('data.componentsCount', 1)
            ->assertJsonPath('data.components.0.attributes.0.name', 'الأبعاد')
            ->assertJsonPath('data.materials.0', 'الأبعاد: 280 × 240 × 65 سم')
            ->assertJsonCount(1, 'data.tags')
            ->assertJsonCount(1, 'data.packages')
            ->assertJsonPath('data.packages.0.id', $publishedPackage->id)
            ->assertJsonPath('data.showroom.isVerified', 1)
            ->assertJsonCount(1, 'data.showroom.branches')
            ->assertJsonCount(1, 'data.reviews')
            ->assertJsonPath('data.reviews.0.user.name', 'طارق العسلي')
            ->assertJsonPath('data.reviews.0.reply.reply', 'شكراً لثقتك يا فندم.')
            ->assertJsonCount(1, 'data.relatedRooms')
            ->assertJsonPath('data.relatedRooms.0.id', $relatedRoom->id);

        // Draft or suspended showroom room returns 404
        $draftRoom = Room::factory()->create(['showrooms_id' => $showroom->id, 'status' => RoomStatus::DRAFT]);
        $this->getJson(route('client.rooms.show', ['room' => $draftRoom->id]))->assertNotFound();

        $suspendedShowroom = Showroom::factory()->suspended()->create(['slug' => 'suspended-showroom-detail']);
        $suspendedRoom = Room::factory()->published()->create(['showrooms_id' => $suspendedShowroom->id]);
        $this->getJson(route('client.rooms.show', ['room' => $suspendedRoom->id]))->assertNotFound();
    }

    public function test_authenticated_client_sees_saved_state_and_can_submit_pending_room_review(): void
    {
        $client = User::factory()->create(['role' => UserScope::CLIENT]);
        $owner = User::factory()->create(['role' => UserScope::VENDOR]);
        $showroom = Showroom::factory()->create();
        $room = Room::factory()->published()->create(['showrooms_id' => $showroom->id]);

        $room->favoritedBy()->attach($client->id);

        // Guest cannot review
        $this->postJson(route('client.rooms.reviews.store', ['room' => $room->id]), [
            'rating' => 5,
            'comment' => 'خامة ممتازة جداً وتشطيب رائع.',
        ])->assertUnauthorized();

        // Showroom owner cannot review
        $this->actingAs($owner, 'web')
            ->postJson(route('client.rooms.reviews.store', ['room' => $room->id]), [
                'rating' => 5,
                'comment' => 'خامة ممتازة جداً وتشطيب رائع.',
            ])->assertForbidden();

        // Client sees isSaved = 1 on catalog & details
        Auth::guard('web')->logout();
        $this->actingAs($client, 'web')
            ->getJson(route('client.rooms.index'))
            ->assertOk()
            ->assertJsonPath('data.items.0.isSaved', 1);

        $this->actingAs($client, 'web')
            ->getJson(route('client.rooms.show', ['room' => $room->id]))
            ->assertOk()
            ->assertJsonPath('data.isSaved', 1);

        // Client submits valid review -> 201 pending moderation
        $createResponse = $this->actingAs($client, 'web')
            ->postJson(route('client.rooms.reviews.store', ['room' => $room->id]), [
                'rating' => 5,
                'comment' => 'غرفة متكاملة وتفصيل ممتاز جداً.',
            ]);

        $createResponse->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.rating', 5)
            ->assertJsonPath('data.status', ReviewStatus::PENDING->value);

        $this->assertDatabaseHas('reviews', [
            'user_id' => $client->id,
            'showrooms_id' => $showroom->id,
            'reviewable_type' => 'room',
            'reviewable_id' => $room->id,
            'rating' => 5,
            'status' => ReviewStatus::PENDING->value,
        ]);

        // Duplicate review rejected with 409 Conflict
        $this->actingAs($client, 'web')
            ->postJson(route('client.rooms.reviews.store', ['room' => $room->id]), [
                'rating' => 4,
                'comment' => 'محاولة تكرار التقييم لنفس الغرفة.',
            ])->assertStatus(409);

        // Draft room review rejected with 404
        $draftRoom = Room::factory()->create(['showrooms_id' => $showroom->id, 'status' => RoomStatus::DRAFT]);
        $this->actingAs($client, 'web')
            ->postJson(route('client.rooms.reviews.store', ['room' => $draftRoom->id]), [
                'rating' => 5,
                'comment' => 'تعليق على غرفة غير منشورة.',
            ])->assertNotFound();
    }

    public function test_existing_room_compare_route_remains_accessible_under_rooms_prefix(): void
    {
        $client = User::factory()->create(['role' => UserScope::CLIENT]);
        $category = Category::factory()->create(['is_active' => true]);
        $showroom = Showroom::factory()->create();
        $r1 = Room::factory()->published()->create(['showrooms_id' => $showroom->id, 'category_id' => $category->id, 'price' => 50000]);
        $r2 = Room::factory()->published()->create(['showrooms_id' => $showroom->id, 'category_id' => $category->id, 'price' => 60000]);

        $this->actingAs($client, 'web')
            ->putJson(route('client.comparisons.sync'), ['roomIds' => [$r1->id, $r2->id]])
            ->assertOk();

        $this->actingAs($client, 'web')
            ->getJson(route('client.rooms.compare'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');
    }
}
