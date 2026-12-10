<?php

namespace Tests\Feature;

use App\Enums\PackageStatus;
use App\Enums\ReviewStatus;
use App\Enums\UserScope;
use App\Enums\VerificationStatus;
use App\Models\Category;
use App\Models\Package;
use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\Room;
use App\Models\Showroom;
use App\Models\ShowroomBranch;
use App\Models\ShowroomVerification;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ClientShowroomTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_list_active_showrooms_with_filters_and_directory_metrics(): void
    {
        $bedrooms = Category::factory()->create(['name' => ['ar' => 'غرف نوم', 'en' => 'Bedrooms'], 'slug' => 'bedrooms', 'is_active' => true]);
        $dining = Category::factory()->create(['name' => ['ar' => 'سفرة', 'en' => 'Dining'], 'slug' => 'dining', 'is_active' => true]);

        $track = Showroom::factory()->create([
            'name' => 'Track Furniture Atelier',
            'slug' => 'track-furniture',
            'bio' => 'أثاث معماري حديث',
            'logo' => 'showrooms/track-logo.png',
        ]);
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

        $norhan = Showroom::factory()->create([
            'name' => 'Norhan Furniture',
            'slug' => 'norhan-furniture',
            'bio' => 'صالونات كلاسيك',
        ]);
        ShowroomBranch::factory()->create([
            'showrooms_id' => $norhan->id,
            'city' => 'الإسكندرية',
            'address' => 'سموحة',
            'is_main' => true,
            'is_active' => true,
        ]);

        // Suspended showroom must never appear
        Showroom::factory()->suspended()->create(['slug' => 'suspended-showroom']);

        // Track: 2 rooms across 2 categories + 1 published package + 5-star approved review
        Room::factory()->published()->create(['showrooms_id' => $track->id, 'category_id' => $bedrooms->id]);
        Room::factory()->published()->create(['showrooms_id' => $track->id, 'category_id' => $dining->id]);
        Package::factory()->create(['showrooms_id' => $track->id, 'status' => PackageStatus::PUBLISHED, 'published_at' => now()]);
        Review::factory()->create(['showrooms_id' => $track->id, 'reviewable_type' => 'showroom', 'reviewable_id' => $track->id, 'rating' => 5, 'status' => ReviewStatus::APPROVED]);

        // Norhan: 1 room across 1 category + 3-star approved review
        Room::factory()->published()->create(['showrooms_id' => $norhan->id, 'category_id' => $bedrooms->id]);
        Review::factory()->create(['showrooms_id' => $norhan->id, 'reviewable_type' => 'showroom', 'reviewable_id' => $norhan->id, 'rating' => 3, 'status' => ReviewStatus::APPROVED]);

        $response = $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.showrooms.index'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.totalShowroomsCount', 2)
            ->assertJsonPath('data.pagination.perPage', 9)
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonCount(2, 'data.filters.cities')
            ->assertJsonCount(2, 'data.filters.categories')
            ->assertJsonPath('data.items.0.id', $track->id)
            ->assertJsonPath('data.items.0.isVerified', 1)
            ->assertJsonPath('data.items.0.ratingAvg', 5)
            ->assertJsonPath('data.items.0.reviewsCount', 1)
            ->assertJsonPath('data.items.0.roomsCount', 2)
            ->assertJsonPath('data.items.0.categoriesCount', 2)
            ->assertJsonPath('data.items.0.packagesCount', 1)
            ->assertJsonPath('data.items.0.city', 'القاهرة');

        // Individual filters work as expected
        $this->getJson(route('client.showrooms.index', ['verifiedOnly' => 1]))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $track->id);

        $this->getJson(route('client.showrooms.index', ['city' => 'القاهرة', 'area' => 'التجمع']))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $track->id);

        $this->getJson(route('client.showrooms.index', ['minRating' => 4]))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $track->id);

        $this->getJson(route('client.showrooms.index', ['categoryId' => $dining->id]))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $track->id);

        $this->getJson(route('client.showrooms.index', ['search' => 'Track']))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $track->id);

        // Combined filter by verifiedOnly, city, minRating, categoryId, and search
        $this->getJson(route('client.showrooms.index', [
            'verifiedOnly' => 1,
            'city' => 'القاهرة',
            'area' => 'التجمع',
            'minRating' => 4,
            'categoryId' => $dining->id,
            'search' => 'Track',
        ]))
            ->assertOk()
            ->assertJsonPath('data.totalShowroomsCount', 2)
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $track->id);

        // Filter matching Norhan only
        $this->getJson(route('client.showrooms.index', ['city' => 'الإسكندرية']))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $norhan->id);
    }

    public function test_guest_and_client_can_fetch_showroom_portfolio_by_slug_or_id(): void
    {
        $client = User::factory()->create(['name' => 'كريم زهران']);
        $bedrooms = Category::factory()->create(['name' => ['ar' => 'غرف نوم', 'en' => 'Bedrooms'], 'slug' => 'bedrooms', 'is_active' => true]);
        $modernTag = Tag::factory()->create(['name' => ['ar' => 'مودرن', 'en' => 'Modern'], 'slug' => 'modern', 'is_active' => true]);

        $showroom = Showroom::factory()->create([
            'name' => 'Track Furniture Atelier',
            'slug' => 'track-furniture-atelier',
            'bio' => 'دار تصميم أثاث معماري',
        ]);
        ShowroomBranch::factory()->create([
            'showrooms_id' => $showroom->id,
            'name' => 'فرع التجمع الخامس',
            'city' => 'القاهرة الجديدة',
            'address' => 'التسعين الشمالي',
            'is_main' => true,
            'is_active' => true,
        ]);
        ShowroomBranch::factory()->create([
            'showrooms_id' => $showroom->id,
            'name' => 'فرع مغلق',
            'is_main' => false,
            'is_active' => false,
        ]);

        $room = Room::factory()->published()->create(['showrooms_id' => $showroom->id, 'category_id' => $bedrooms->id]);
        $room->tags()->attach($modernTag->id);
        $client->favoriteRooms()->attach($room->id);

        $package = Package::factory()->create(['showrooms_id' => $showroom->id, 'status' => PackageStatus::PUBLISHED, 'published_at' => now()]);
        $package->rooms()->attach($room->id, ['sort_order' => 1]);

        $approvedReview = Review::factory()->create([
            'user_id' => $client->id,
            'showrooms_id' => $showroom->id,
            'reviewable_type' => 'showroom',
            'reviewable_id' => $showroom->id,
            'rating' => 5,
            'comment' => 'خامات ممتازة',
            'status' => ReviewStatus::APPROVED,
        ]);
        ReviewReply::factory()->create([
            'reviews_id' => $approvedReview->id,
            'user_id' => $showroom->user_id,
            'reply' => 'شكراً لثقتكم',
            'status' => ReviewStatus::APPROVED,
        ]);

        // Pending review must be excluded
        Review::factory()->create([
            'showrooms_id' => $showroom->id,
            'reviewable_type' => 'room',
            'reviewable_id' => $room->id,
            'status' => ReviewStatus::PENDING,
        ]);

        $this->actingAs($client, 'web')
            ->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.showrooms.show', 'track-furniture-atelier'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.showroom.id', $showroom->id)
            ->assertJsonPath('data.stats.roomsCount', 1)
            ->assertJsonPath('data.stats.categoriesCount', 1)
            ->assertJsonPath('data.stats.packagesCount', 1)
            ->assertJsonCount(1, 'data.tags')
            ->assertJsonCount(1, 'data.packages')
            ->assertJsonCount(1, 'data.rooms')
            ->assertJsonPath('data.rooms.0.isSaved', 1)
            ->assertJsonCount(1, 'data.collections')
            ->assertJsonCount(1, 'data.reviews')
            ->assertJsonPath('data.reviews.0.user.name', 'كريم زهران')
            ->assertJsonPath('data.reviews.0.reply.reply', 'شكراً لثقتكم')
            ->assertJsonCount(1, 'data.branches')
            ->assertJsonPath('data.branches.0.isMain', 1);

        // Guest request by numeric ID works too and sees isSaved: 0
        Auth::guard('web')->logout();

        $this->getJson(route('client.showrooms.show', $showroom->id))
            ->assertOk()
            ->assertJsonPath('data.rooms.0.isSaved', 0);

        // Suspended showroom returns 404
        $suspended = Showroom::factory()->suspended()->create(['slug' => 'closed-showroom']);
        $this->getJson(route('client.showrooms.show', $suspended->slug))->assertNotFound();
    }

    public function test_authenticated_client_can_submit_showroom_review_once(): void
    {
        $showroom = Showroom::factory()->create(['slug' => 'track-studio']);
        $vendor = User::factory()->create(['role' => UserScope::VENDOR]);
        $client = User::factory()->create();

        // Guest -> 401, Vendor -> 403
        $this->postJson(route('client.showrooms.reviews.store', 'track-studio'), [
            'rating' => 5,
            'comment' => 'معرض رائع جداً',
        ])->assertUnauthorized();

        $this->actingAs($vendor, 'web')
            ->postJson(route('client.showrooms.reviews.store', 'track-studio'), [
                'rating' => 5,
                'comment' => 'معرض رائع جداً',
            ])->assertForbidden();

        // Client submits pending review
        $this->actingAs($client, 'web')
            ->postJson(route('client.showrooms.reviews.store', 'track-studio'), [
                'rating' => 5,
                'comment' => 'تجربة ممتازة وخامات محترمة',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.rating', 5)
            ->assertJsonPath('data.status', ReviewStatus::PENDING->value);

        // Duplicate review by same client returns 409 Conflict
        $this->actingAs($client, 'web')
            ->postJson(route('client.showrooms.reviews.store', 'track-studio'), [
                'rating' => 4,
                'comment' => 'تقييم مكرر',
            ])
            ->assertStatus(409)
            ->assertJsonPath('success', false);
    }
}
