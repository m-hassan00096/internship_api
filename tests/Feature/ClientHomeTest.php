<?php

namespace Tests\Feature;

use App\Enums\DiscountType;
use App\Enums\PageStatus;
use App\Enums\ReviewStatus;
use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Enums\VerificationStatus;
use App\Models\Category;
use App\Models\ContactInfo;
use App\Models\Package;
use App\Models\Page;
use App\Models\Promotion;
use App\Models\PromotionType;
use App\Models\Review;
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
use Tests\TestCase;

class ClientHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_fetch_home_payload_with_public_published_data_only(): void
    {
        $category = Category::factory()->create([
            'name' => ['ar' => 'غرف نوم', 'en' => 'Bedrooms'],
            'slug' => 'bedrooms',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $inactiveCategory = Category::factory()->create([
            'name' => ['ar' => 'قسم معطل', 'en' => 'Inactive Category'],
            'slug' => 'inactive-cat',
            'is_active' => false,
        ]);

        $modernTag = Tag::factory()->create([
            'name' => ['ar' => 'مودرن', 'en' => 'Modern'],
            'slug' => 'modern',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Tag::factory()->create([
            'name' => ['ar' => 'مخفي', 'en' => 'Hidden Tag'],
            'slug' => 'hidden-tag',
            'is_active' => false,
        ]);

        $verifiedShowroom = Showroom::factory()->create([
            'name' => 'Track Furniture Atelier',
            'phone' => '+20222223333',
            'whatsapp' => '+201011112222',
        ]);
        ShowroomBranch::factory()->create([
            'showrooms_id' => $verifiedShowroom->id,
            'city' => 'القاهرة الجديدة',
            'address' => 'التجمع الخامس',
            'whatsapp' => '+201011112222',
            'is_main' => true,
            'is_active' => true,
        ]);
        ShowroomVerification::factory()->create([
            'showrooms_id' => $verifiedShowroom->id,
            'status' => VerificationStatus::APPROVED,
            'start_at' => now()->subDay(),
            'end_at' => now()->addMonth(),
        ]);

        $suspendedShowroom = Showroom::factory()->suspended()->create(['name' => 'Suspended Store']);
        Room::factory()->published()->create([
            'showrooms_id' => $suspendedShowroom->id,
            'category_id' => $category->id,
            'name' => 'غرفة معرض موقوف',
        ]);

        // Promoted room & non-promoted room in active showroom
        $room1 = Room::factory()->published()->create([
            'showrooms_id' => $verifiedShowroom->id,
            'category_id' => $category->id,
            'name' => 'غرفة نوم ميلانو',
            'price' => 100000,
            'discount_type' => DiscountType::FIXED,
            'discount_value' => 5000,
        ]);
        RoomImage::factory()->create(['rooms_id' => $room1->id, 'is_primary' => true, 'image_path' => 'rooms/milano.jpg']);
        $comp1 = RoomComponent::factory()->create(['rooms_id' => $room1->id, 'name' => 'سرير 180', 'quantity' => 1]);
        RoomComponentAttribute::factory()->create(['room_component_id' => $comp1->id, 'name' => 'الخامة', 'value' => 'زان روماني', 'unit' => null]);
        $room1->tags()->attach($modernTag->id);

        $room2 = Room::factory()->published()->create([
            'showrooms_id' => $verifiedShowroom->id,
            'category_id' => $category->id,
            'name' => 'غرفة نوم رويال',
            'price' => 89000,
        ]);
        RoomImage::factory()->create(['rooms_id' => $room2->id, 'is_primary' => true, 'image_path' => 'rooms/royal.jpg']);
        $comp2 = RoomComponent::factory()->create(['rooms_id' => $room2->id, 'name' => 'دولاب 280', 'quantity' => 1]);
        RoomComponentAttribute::factory()->create(['room_component_id' => $comp2->id, 'name' => 'الخامة', 'value' => 'قرو طبيعي', 'unit' => null]);
        $room2->tags()->attach($modernTag->id);

        // Draft room should never appear in stats or lists
        Room::factory()->create([
            'showrooms_id' => $verifiedShowroom->id,
            'category_id' => $category->id,
            'name' => 'غرفة مسودة',
        ]);

        // Approved vs pending reviews
        Review::factory()->create([
            'showrooms_id' => $verifiedShowroom->id,
            'reviewable_type' => 'room',
            'reviewable_id' => $room1->id,
            'rating' => 5,
            'status' => ReviewStatus::APPROVED,
        ]);
        Review::factory()->create([
            'showrooms_id' => $verifiedShowroom->id,
            'reviewable_type' => 'room',
            'reviewable_id' => $room1->id,
            'rating' => 1,
            'status' => ReviewStatus::PENDING,
        ]);

        // Package with savings calculation
        $package = Package::factory()->published()->create([
            'showrooms_id' => $verifiedShowroom->id,
            'name' => 'باقة الفيلا المودرن',
            'price' => 150000,
        ]);
        $package->rooms()->attach([
            $room1->id => ['sort_order' => 1],
            $room2->id => ['sort_order' => 2],
        ]);

        // Banner & Home promotions
        $bannerType = PromotionType::factory()->create(['placement' => 'banner']);
        $homeType = PromotionType::factory()->create(['placement' => 'home']);

        Promotion::factory()->active()->create([
            'showrooms_id' => $verifiedShowroom->id,
            'promotable_type' => 'room',
            'promotable_id' => $room2->id,
            'promotion_type_id' => $bannerType->id,
        ]);
        Promotion::factory()->active()->create([
            'showrooms_id' => $verifiedShowroom->id,
            'promotable_type' => 'room',
            'promotable_id' => $room1->id,
            'promotion_type_id' => $homeType->id,
        ]);

        Page::factory()->create([
            'slug' => 'about',
            'title' => ['ar' => 'عن المنصة', 'en' => 'About Us'],
            'status' => PageStatus::ACTIVE,
        ]);
        Page::factory()->create([
            'slug' => 'hidden-page',
            'title' => ['ar' => 'صفحة مخفية', 'en' => 'Hidden'],
            'status' => PageStatus::INACTIVE,
        ]);
        ContactInfo::instance();

        $response = $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.home'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.stats.showroomsCount', 1)
            ->assertJsonPath('data.stats.roomsCount', 2)
            ->assertJsonPath('data.stats.packagesCount', 1)
            ->assertJsonPath('data.stats.collectionsCount', 1)
            ->assertJsonCount(1, 'data.heroBanners')
            ->assertJsonPath('data.heroBanners.0.targetType', 'room')
            ->assertJsonPath('data.heroBanners.0.targetId', $room2->id)
            ->assertJsonCount(1, 'data.promoBanners')
            ->assertJsonPath('data.promoBanners.0.targetId', $room1->id)
            ->assertJsonCount(1, 'data.categories')
            ->assertJsonPath('data.categories.0.name', 'غرف نوم')
            ->assertJsonPath('data.categories.0.roomsCount', 2)
            ->assertJsonCount(1, 'data.featuredPackages')
            ->assertJsonPath('data.featuredPackages.0.originalPrice', 189000)
            ->assertJsonPath('data.featuredPackages.0.savings', 39000)
            ->assertJsonPath('data.featuredPackages.0.showroom.isVerified', 1)
            ->assertJsonPath('data.featuredPackages.0.showroom.whatsapp', '+201011112222')
            ->assertJsonMissingPath('data.featuredPackages.0.sku')
            ->assertJsonMissingPath('data.featuredPackages.0.showroom.logo')
            ->assertJsonMissingPath('data.featuredPackages.0.showroom.slug')
            ->assertJsonMissingPath('data.featuredPackages.0.rooms.0.image')
            ->assertJsonCount(1, 'data.featuredShowrooms')
            ->assertJsonPath('data.featuredShowrooms.0.isVerified', 1)
            ->assertJsonPath('data.featuredShowrooms.0.ratingAvg', 5)
            ->assertJsonMissingPath('data.featuredShowrooms.0.logo')
            ->assertJsonMissingPath('data.featuredShowrooms.0.reviewsCount')
            ->assertJsonMissingPath('data.featuredShowrooms.0.city')
            ->assertJsonMissingPath('data.featuredShowrooms.0.address')
            ->assertJsonCount(2, 'data.featuredRooms')
            ->assertJsonPath('data.featuredRooms.0.isPromoted', 1)
            ->assertJsonPath('data.featuredRooms.0.price', 95000)
            ->assertJsonPath('data.featuredRooms.0.isSaved', 0)
            ->assertJsonMissingPath('data.featuredRooms.0.sku')
            ->assertJsonMissingPath('data.featuredRooms.0.hasDiscount')
            ->assertJsonMissingPath('data.featuredRooms.0.discountAmount')
            ->assertJsonMissingPath('data.featuredRooms.0.finalPrice')
            ->assertJsonMissingPath('data.featuredRooms.0.warranty')
            ->assertJsonMissingPath('data.featuredRooms.0.preparationDays')
            ->assertJsonMissingPath('data.featuredRooms.0.availabilityStatus')
            ->assertJsonCount(2, 'data.comparisonPreview')
            ->assertJsonMissingPath('data.comparisonPreview.0.sku')
            ->assertJsonMissingPath('data.comparisonPreview.0.finalPrice')
            ->assertJsonMissingPath('data.comparisonPreview.0.components')
            ->assertJsonMissingPath('data.comparisonPreview.0.preparationDays')
            ->assertJsonCount(1, 'data.curatedCollections')
            ->assertJsonPath('data.curatedCollections.0.name', 'مودرن')
            ->assertJsonPath('data.curatedCollections.0.roomsCount', 2)
            ->assertJsonMissingPath('data.curatedCollections.0.featuredShowroom.slug')
            ->assertJsonPath('data.plannerPreview.roomsCount', 2)
            ->assertJsonPath('data.plannerPreview.budget', 300000)
            ->assertJsonPath('data.plannerPreview.totalSelected', 184000)
            ->assertJsonPath('data.plannerPreview.remaining', 116000)
            ->assertJsonPath('data.plannerPreview.coveragePercentage', 61.3)
            ->assertJsonPath('data.plannerPreview.isUserProject', 0)
            ->assertJsonMissingPath('data.footer');

        $this->assertNotContains($inactiveCategory->id, collect($response->json('data.categories'))->pluck('id')->all());

        // Check English localization on categories & collections
        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('client.home'))
            ->assertOk()
            ->assertJsonPath('data.categories.0.name', 'Bedrooms')
            ->assertJsonPath('data.curatedCollections.0.name', 'Modern');

        // Verify standalone footer endpoint returns active pages localized and contact info
        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.footer'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data.pages')
            ->assertJsonPath('data.pages.0.slug', 'about')
            ->assertJsonPath('data.pages.0.title', 'عن المنصة')
            ->assertJsonPath('data.contactInfo.email', 'support@baytfolio.com');

        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('client.footer'))
            ->assertOk()
            ->assertJsonPath('data.pages.0.title', 'About Us');
    }

    public function test_home_provides_default_hero_banner_when_no_banner_promotion_is_active(): void
    {
        $response = $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.home'));

        $response->assertOk()
            ->assertJsonCount(1, 'data.heroBanners')
            ->assertJsonPath('data.heroBanners.0.isPromoted', 0)
            ->assertJsonPath('data.heroBanners.0.title', __('client/home.banners.hero_title'));
    }

    public function test_client_search_supports_unified_and_typed_filtering(): void
    {
        $bedrooms = Category::factory()->create(['name' => ['ar' => 'نوم', 'en' => 'Bedrooms'], 'is_active' => true]);
        $dining = Category::factory()->create(['name' => ['ar' => 'سفرة', 'en' => 'Dining'], 'is_active' => true]);

        $showroom = Showroom::factory()->create(['name' => 'Norhan Furniture']);
        $promotedShowroom = Showroom::factory()->create([
            'name' => 'Norhan Studio Promoted',
            'logo' => 'showrooms/logos/norhan.png',
        ]);
        $searchType = PromotionType::factory()->create(['placement' => 'search']);
        Promotion::factory()->active()->create([
            'showrooms_id' => $promotedShowroom->id,
            'promotable_type' => 'showroom',
            'promotable_id' => $promotedShowroom->id,
            'promotion_type_id' => $searchType->id,
        ]);

        $bedroom = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $bedrooms->id,
            'name' => 'غرفة نوم كلاسيك',
        ]);
        Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $dining->id,
            'name' => 'غرفة سفرة كلاسيك',
        ]);
        $package = Package::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'name' => 'باقة كلاسيك متكاملة',
        ]);
        $package->rooms()->attach($bedroom->id, ['sort_order' => 1]);

        // Unified search with keyword + category
        $this->getJson(route('client.search', [
            'keyword' => 'كلاسيك',
            'categoryId' => $bedrooms->id,
            'type' => 'all',
        ]))
            ->assertOk()
            ->assertJsonPath('data.type', 'all')
            ->assertJsonPath('data.directMatch', null)
            ->assertJsonPath('data.counts.rooms', 1)
            ->assertJsonPath('data.counts.packages', 1)
            ->assertJsonPath('data.rooms.0.id', $bedroom->id);

        // Keyword matching a category populates directMatch and finds rooms in that category
        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.search', [
                'keyword' => 'نوم',
                'type' => 'all',
            ]))
            ->assertOk()
            ->assertJsonPath('data.directMatch.type', 'category')
            ->assertJsonPath('data.directMatch.id', $bedrooms->id)
            ->assertJsonPath('data.directMatch.roomsCount', 1)
            ->assertJsonPath('data.counts.rooms', 1);

        // Promoted showroom appears first with isPromoted = 1, logo, and full tab counts kept
        $this->getJson(route('client.search', [
            'keyword' => 'Norhan',
            'type' => 'showrooms',
        ]))
            ->assertOk()
            ->assertJsonPath('data.type', 'showrooms')
            ->assertJsonPath('data.counts.rooms', 2)
            ->assertJsonPath('data.counts.packages', 1)
            ->assertJsonPath('data.counts.showrooms', 2)
            ->assertJsonPath('data.counts.total', 5)
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonPath('data.items.0.id', $promotedShowroom->id)
            ->assertJsonPath('data.items.0.isPromoted', 1)
            ->assertJsonPath('data.items.0.logo', '/storage/showrooms/logos/norhan.png')
            ->assertJsonPath('data.items.1.id', $showroom->id)
            ->assertJsonPath('data.items.1.isPromoted', 0);
    }

    public function test_client_can_compare_published_rooms_and_validates_bounds(): void
    {
        $showroomA = Showroom::factory()->create(['whatsapp' => '+201000000001']);
        ShowroomBranch::factory()->create([
            'showrooms_id' => $showroomA->id,
            'name' => 'فرع التجمع',
            'city' => 'القاهرة الجديدة',
            'address' => 'التجمع الخامس',
            'is_main' => true,
            'is_active' => true,
        ]);

        $showroomB = Showroom::factory()->create(['whatsapp' => '+201000000002']);

        $tag = Tag::factory()->create([
            'name' => ['ar' => 'مودرن', 'en' => 'Modern'],
            'slug' => 'modern-compare',
            'is_active' => true,
        ]);

        $roomA = Room::factory()->published()->create([
            'showrooms_id' => $showroomA->id,
            'name' => 'Room A',
            'description' => 'غرفة نوم مودرن',
            'price' => 60000,
            'discount_type' => DiscountType::FIXED,
            'discount_value' => 10000,
        ]);
        $roomA->tags()->attach($tag->id);
        $compA = RoomComponent::factory()->create(['rooms_id' => $roomA->id, 'name' => 'سرير 180', 'quantity' => 1]);
        RoomComponentAttribute::factory()->create(['room_component_id' => $compA->id, 'name' => 'الخشب', 'value' => 'زان روماني', 'unit' => null]);

        $pkg = Package::factory()->published()->create(['showrooms_id' => $showroomA->id, 'name' => 'باقة التوفير', 'price' => 120000]);
        $pkg->rooms()->attach($roomA->id, ['sort_order' => 1]);

        $roomB = Room::factory()->published()->create(['showrooms_id' => $showroomB->id, 'name' => 'Room B', 'price' => 60000]);
        $draftRoom = Room::factory()->create(['showrooms_id' => $showroomA->id, 'name' => 'Draft Room']);

        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.rooms.compare', ['roomIds' => [$roomB->id, $roomA->id]]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $roomB->id)
            ->assertJsonPath('data.0.isLowestPrice', 0)
            ->assertJsonPath('data.1.id', $roomA->id)
            ->assertJsonPath('data.1.finalPrice', 50000)
            ->assertJsonPath('data.1.discountAmount', 10000)
            ->assertJsonPath('data.1.isLowestPrice', 1)
            ->assertJsonPath('data.1.isSaved', 0)
            ->assertJsonPath('data.1.componentsCount', 1)
            ->assertJsonPath('data.1.showroom.whatsapp', '+201000000001')
            ->assertJsonPath('data.1.showroom.branchesCount', 1)
            ->assertJsonPath('data.1.tags.0.name', 'مودرن')
            ->assertJsonPath('data.1.packages.0.id', $pkg->id)
            ->assertJsonMissingPath('data.0.sku')
            ->assertJsonMissingPath('data.1.sku')
            ->assertJsonMissingPath('data.1.category')
            ->assertJsonMissingPath('data.1.componentsSummary');

        // Needs at least 2 distinct roomIds
        $this->getJson(route('client.rooms.compare', ['roomIds' => [$roomA->id]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['roomIds']);

        // Draft room cannot be compared
        $this->getJson(route('client.rooms.compare', ['roomIds' => [$roomA->id, $draftRoom->id]]))
            ->assertNotFound();
    }

    public function test_header_endpoint_handles_guest_client_and_non_client_scopes(): void
    {
        Category::factory()->create([
            'name' => ['ar' => 'غرف نوم', 'en' => 'Bedrooms'],
            'slug' => 'bedrooms',
            'is_active' => true,
        ]);

        // Guest request
        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.header'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.isAuthenticated', 0)
            ->assertJsonPath('data.user', null)
            ->assertJsonPath('data.counters.favoritesCount', 0)
            ->assertJsonPath('data.counters.myHomeRoomsCount', 0)
            ->assertJsonCount(1, 'data.categories')
            ->assertJsonPath('data.categories.0.name', 'غرف نوم');

        // Authenticated active client
        $client = User::factory()->create([
            'name' => 'يوسف عميل',
            'email' => 'youssef.client@example.com',
            'role' => UserScope::CLIENT,
            'user_active' => UserActive::ACTIVE,
        ]);

        $this->actingAs($client, 'web')
            ->getJson(route('client.header'))
            ->assertOk()
            ->assertJsonPath('data.isAuthenticated', 1)
            ->assertJsonPath('data.user.id', $client->id)
            ->assertJsonPath('data.user.name', 'يوسف عميل')
            ->assertJsonPath('data.user.email', 'youssef.client@example.com');

        // Vendor user logged into web session does not leak into client navbar state
        $vendor = User::factory()->create([
            'role' => UserScope::VENDOR,
            'user_active' => UserActive::ACTIVE,
        ]);

        $this->actingAs($vendor, 'web')
            ->getJson(route('client.header'))
            ->assertOk()
            ->assertJsonPath('data.isAuthenticated', 0)
            ->assertJsonPath('data.user', null);
    }
}
