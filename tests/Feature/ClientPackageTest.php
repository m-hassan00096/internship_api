<?php

namespace Tests\Feature;

use App\Enums\FaqStatus;
use App\Enums\PackageStatus;
use App\Enums\PromotionStatus;
use App\Enums\ReviewStatus;
use App\Enums\VerificationStatus;
use App\Models\Category;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Package;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientPackageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_list_packages_with_budget_showroom_and_strict_and_category_filters(): void
    {
        $bedrooms = Category::factory()->create(['name' => ['ar' => 'غرف نوم', 'en' => 'Bedrooms'], 'slug' => 'bedrooms', 'is_active' => true]);
        $kids = Category::factory()->create(['name' => ['ar' => 'غرف أطفال', 'en' => 'Kids'], 'slug' => 'kids', 'is_active' => true]);
        $dining = Category::factory()->create(['name' => ['ar' => 'سفرة', 'en' => 'Dining'], 'slug' => 'dining', 'is_active' => true]);

        $showroomA = Showroom::factory()->create(['name' => 'Track Atelier']);
        $showroomB = Showroom::factory()->create(['name' => 'Norhan Furniture']);
        $suspendedShowroom = Showroom::factory()->suspended()->create();

        $bedroomRoom = Room::factory()->published()->create(['showrooms_id' => $showroomA->id, 'category_id' => $bedrooms->id, 'price' => 85000]);
        $kidsRoom = Room::factory()->published()->create(['showrooms_id' => $showroomA->id, 'category_id' => $kids->id, 'price' => 45000]);
        $diningRoom = Room::factory()->published()->create(['showrooms_id' => $showroomB->id, 'category_id' => $dining->id, 'price' => 70000]);
        $secondBedroom = Room::factory()->published()->create(['showrooms_id' => $showroomB->id, 'category_id' => $bedrooms->id, 'price' => 75000]);

        RoomImage::factory()->create(['rooms_id' => $bedroomRoom->id, 'is_primary' => true, 'image_path' => 'rooms/bedroom.jpg']);

        // Package 1 (115k, original 130k -> savings 15k, bedrooms + kids)
        $pkgBedKids = Package::factory()->create([
            'showrooms_id' => $showroomA->id,
            'name' => 'باقة النوم والأطفال',
            'price' => 115000,
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
        $pkgBedKids->rooms()->attach([
            $bedroomRoom->id => ['sort_order' => 1],
            $kidsRoom->id => ['sort_order' => 2],
        ]);

        // Package 2 (120k, original 145k -> savings 25k, dining + bedroom, promoted)
        $pkgDiningBed = Package::factory()->create([
            'showrooms_id' => $showroomB->id,
            'name' => 'باقة السفرة والنوم',
            'price' => 120000,
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now(),
        ]);
        $pkgDiningBed->rooms()->attach([
            $diningRoom->id => ['sort_order' => 1],
            $secondBedroom->id => ['sort_order' => 2],
        ]);

        $promoType = PromotionType::factory()->create(['placement' => 'home_banner', 'is_active' => true]);
        Promotion::factory()->create([
            'showrooms_id' => $showroomB->id,
            'promotable_type' => 'package',
            'promotable_id' => $pkgDiningBed->id,
            'promotion_type_id' => $promoType->id,
            'status' => PromotionStatus::ACTIVE,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
        ]);

        // Draft and suspended packages must be excluded
        Package::factory()->create(['showrooms_id' => $showroomA->id, 'status' => PackageStatus::DRAFT]);
        Package::factory()->create(['showrooms_id' => $suspendedShowroom->id, 'status' => PackageStatus::PUBLISHED]);

        // Default list sorts by most_savings (pkgDiningBed 25k > pkgBedKids 15k)
        $response = $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.packages.index'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pagination.perPage', 6)
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonCount(2, 'data.filters.showrooms')
            ->assertJsonCount(3, 'data.filters.categories')
            ->assertJsonPath('data.filters.showrooms.0.packagesCount', 1)
            ->assertJsonPath('data.filters.categories.0.packagesCount', 2)
            ->assertJsonPath('data.featuredPackage.id', $pkgDiningBed->id)
            ->assertJsonPath('data.items.0.id', $pkgDiningBed->id)
            ->assertJsonPath('data.items.0.savings', 25000)
            ->assertJsonPath('data.items.1.id', $pkgBedKids->id)
            ->assertJsonPath('data.items.1.rooms.0.image', url('/storage/rooms/bedroom.jpg'));

        // AND matching on categoryIds: only pkgBedKids contains BOTH bedrooms AND kids
        $this->getJson(route('client.packages.index', ['categoryIds' => [$bedrooms->id, $kids->id]]))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $pkgBedKids->id);

        // Budget range & custom budgetMin/Max + sort price_asc
        $this->getJson(route('client.packages.index', [
            'budgetRange' => '100k_150k',
            'showroomIds' => [$showroomA->id],
            'sort' => 'price_asc',
        ]))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $pkgBedKids->id);
    }

    public function test_guest_can_view_package_details_localized_and_unavailable_packages_return_not_found(): void
    {
        $category = Category::factory()->create(['name' => ['ar' => 'غرف نوم', 'en' => 'Bedrooms'], 'slug' => 'bedrooms', 'is_active' => true]);

        $showroom = Showroom::factory()->create(['name' => 'Track Furniture Atelier', 'bio' => 'معرض معتمد']);
        ShowroomBranch::factory()->create([
            'showrooms_id' => $showroom->id,
            'name' => 'التجمع الخامس',
            'city' => 'القاهرة الجديدة',
            'address' => 'التسعين الشمالي',
            'is_main' => true,
            'is_active' => true,
        ]);
        ShowroomVerification::factory()->create([
            'showrooms_id' => $showroom->id,
            'status' => VerificationStatus::APPROVED,
            'start_at' => now()->subDay(),
            'end_at' => now()->addMonth(),
        ]);

        Review::factory()->create([
            'showrooms_id' => $showroom->id,
            'reviewable_type' => 'showroom',
            'reviewable_id' => $showroom->id,
            'rating' => 5,
            'status' => ReviewStatus::APPROVED,
        ]);

        $room1 = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'name' => 'غرفة نوم ماستر',
            'price' => 120000,
            'preparation_days' => 15,
            'warranty' => '5 سنوات',
        ]);
        $room2 = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'name' => 'غرفة أطفال',
            'price' => 80000,
            'preparation_days' => 20,
            'warranty' => '5 سنوات',
        ]);

        $component = RoomComponent::factory()->create(['rooms_id' => $room1->id, 'name' => 'السرير الماستر', 'quantity' => 1]);
        RoomComponentAttribute::factory()->create(['room_component_id' => $component->id, 'name' => 'الخامة', 'value' => 'زان أحمر', 'unit' => null]);

        $package = Package::factory()->create([
            'showrooms_id' => $showroom->id,
            'name' => 'باقة الأناقة الهندسية 2025',
            'sku' => 'BF-TRK-2025-4R',
            'price' => 160000,
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now(),
        ]);
        $package->rooms()->attach([
            $room1->id => ['sort_order' => 1],
            $room2->id => ['sort_order' => 2],
        ]);

        $relatedPackage = Package::factory()->create([
            'showrooms_id' => $showroom->id,
            'name' => 'باقة أخرى مقترحة',
            'price' => 98000,
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        $draftPackage = Package::factory()->create(['showrooms_id' => $showroom->id, 'status' => PackageStatus::DRAFT]);

        $faqCategory = FaqCategory::factory()->create(['slug' => 'packages', 'is_active' => true]);
        Faq::factory()->create([
            'faq_category_id' => $faqCategory->id,
            'question' => ['ar' => 'هل المعاينة مجانية؟', 'en' => 'Is showroom visit free?'],
            'answer' => ['ar' => 'نعم المعاينة مجانية.', 'en' => 'Yes, showroom visits are free.'],
            'status' => FaqStatus::ACTIVE,
        ]);

        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.packages.show', $package->id))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $package->id)
            ->assertJsonPath('data.sku', 'BF-TRK-2025-4R')
            ->assertJsonPath('data.price', 160000)
            ->assertJsonPath('data.originalPrice', 200000)
            ->assertJsonPath('data.savings', 40000)
            ->assertJsonPath('data.discountPercentage', 20)
            ->assertJsonPath('data.highlights.preparationDays', 20)
            ->assertJsonPath('data.highlights.warranties.0', '5 سنوات')
            ->assertJsonPath('data.highlights.materials.0', 'الخامة: زان أحمر')
            ->assertJsonPath('data.showroom.isVerified', 1)
            ->assertJsonPath('data.showroom.branchesCount', 1)
            ->assertJsonPath('data.showroom.roomsCount', 2)
            ->assertJsonPath('data.showroom.ratingAvg', 5)
            ->assertJsonCount(2, 'data.rooms')
            ->assertJsonPath('data.rooms.0.components.0.name', 'السرير الماستر')
            ->assertJsonCount(1, 'data.faqs')
            ->assertJsonPath('data.faqs.0.question', 'هل المعاينة مجانية؟')
            ->assertJsonCount(1, 'data.relatedPackages')
            ->assertJsonPath('data.relatedPackages.0.id', $relatedPackage->id);

        // English FAQ localization
        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('client.packages.show', $package->id))
            ->assertOk()
            ->assertJsonPath('data.faqs.0.question', 'Is showroom visit free?');

        // Draft or missing package returns 404
        $this->getJson(route('client.packages.show', $draftPackage->id))->assertNotFound();
        $this->getJson(route('client.packages.show', 999999))->assertNotFound();
    }

    public function test_packages_catalog_supports_rooms_count_material_and_recommended_sorting(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $showroom = Showroom::factory()->create(['name' => 'Atelier One']);

        // Create 3-room package with 'زان أحمر' material
        $threeRooms = Room::factory()->count(3)->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'price' => 50000,
        ]);
        $comp = RoomComponent::query()->create([
            'rooms_id' => $threeRooms->first()->id,
            'name' => 'سرير كينج',
            'quantity' => 1,
            'sort_order' => 1,
        ]);
        RoomComponentAttribute::query()->create([
            'room_component_id' => $comp->id,
            'name' => 'الخامة',
            'value' => 'خشب زان أحمر طبيعي',
            'sort_order' => 1,
        ]);

        $pkgThree = Package::factory()->create([
            'showrooms_id' => $showroom->id,
            'price' => 130000,
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
        $pkgThree->rooms()->attach(
            $threeRooms->mapWithKeys(static fn (Room $r, int $i): array => [$r->id => ['sort_order' => $i + 1]])->all()
        );

        // Create 6-room villa package promoted
        $sixRooms = Room::factory()->count(6)->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'price' => 60000,
        ]);
        $pkgSix = Package::factory()->create([
            'showrooms_id' => $showroom->id,
            'price' => 330000,
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now(),
        ]);
        $pkgSix->rooms()->attach(
            $sixRooms->mapWithKeys(static fn (Room $r, int $i): array => [$r->id => ['sort_order' => $i + 1]])->all()
        );

        $promoType = PromotionType::factory()->create(['placement' => 'home_banner', 'is_active' => true]);
        Promotion::factory()->create([
            'showrooms_id' => $showroom->id,
            'promotable_type' => 'package',
            'promotable_id' => $pkgSix->id,
            'promotion_type_id' => $promoType->id,
            'status' => PromotionStatus::ACTIVE,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
        ]);

        $this->getJson(route('client.packages.index', ['roomsCount' => '3']))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $pkgThree->id);

        $this->getJson(route('client.packages.index', ['roomsCount' => '6+']))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $pkgSix->id);

        $this->getJson(route('client.packages.index', ['material' => 'زان أحمر']))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $pkgThree->id);

        $this->getJson(route('client.packages.index', ['sort' => 'recommended']))
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $pkgSix->id);
    }
}
