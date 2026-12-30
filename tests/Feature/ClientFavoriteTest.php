<?php

namespace Tests\Feature;

use App\Enums\DiscountType;
use App\Enums\ReviewStatus;
use App\Enums\UserScope;
use App\Enums\VerificationStatus;
use App\Models\Category;
use App\Models\Review;
use App\Models\Room;
use App\Models\RoomComponent;
use App\Models\RoomImage;
use App\Models\Showroom;
use App\Models\ShowroomVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientFavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_non_client_cannot_access_favorites_endpoints(): void
    {
        $this->getJson(route('client.favorites.index'))->assertUnauthorized();
        $this->postJson(route('client.favorites.store', 1))->assertUnauthorized();
        $this->deleteJson(route('client.favorites.destroy', 1))->assertUnauthorized();

        $vendor = User::factory()->create(['role' => UserScope::VENDOR]);

        $this->actingAs($vendor, 'web')
            ->getJson(route('client.favorites.index'))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_client_can_add_remove_and_undo_favorites_and_syncs_is_saved_flag(): void
    {
        $client = User::factory()->create();
        $otherClient = User::factory()->create();

        $category = Category::factory()->create([
            'name' => ['ar' => 'غرف نوم', 'en' => 'Bedrooms'],
            'slug' => 'bedrooms',
            'is_active' => true,
        ]);

        $showroom = Showroom::factory()->create(['name' => 'Track Furniture Atelier']);

        $roomA = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'name' => 'غرفة نوم ميلانو',
            'price' => 95000,
        ]);

        $roomB = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'name' => 'غرفة نوم رويال',
            'price' => 88000,
        ]);

        $draftRoom = Room::factory()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'name' => 'غرفة مسودة',
        ]);

        $suspendedShowroom = Showroom::factory()->suspended()->create();
        $suspendedRoom = Room::factory()->published()->create([
            'showrooms_id' => $suspendedShowroom->id,
            'category_id' => $category->id,
        ]);

        // Unpublished or suspended showroom rooms cannot be favorited
        $this->actingAs($client, 'web')
            ->postJson(route('client.favorites.store', $draftRoom->id))
            ->assertNotFound();

        $this->actingAs($client, 'web')
            ->postJson(route('client.favorites.store', $suspendedRoom->id))
            ->assertNotFound();

        // Add roomA to favorites (idempotent on duplicate call)
        $this->actingAs($client, 'web')
            ->postJson(route('client.favorites.store', $roomA->id))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.roomId', $roomA->id)
            ->assertJsonPath('data.isSaved', 1)
            ->assertJsonPath('data.totalSaved', 1);

        $this->actingAs($client, 'web')
            ->postJson(route('client.favorites.store', $roomA->id))
            ->assertOk()
            ->assertJsonPath('data.totalSaved', 1);

        // Search and Compare reflect real isSaved for this client, while another client sees 0
        $this->actingAs($client, 'web')
            ->getJson(route('client.search', ['type' => 'rooms', 'keyword' => 'ميلانو']))
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $roomA->id)
            ->assertJsonPath('data.items.0.isSaved', 1);

        $client->comparisonRooms()->sync([$roomA->id, $roomB->id]);
        $otherClient->comparisonRooms()->sync([$roomA->id, $roomB->id]);

        $this->actingAs($client, 'web')
            ->getJson(route('client.rooms.compare'))
            ->assertOk()
            ->assertJsonPath('data.0.isSaved', 1)
            ->assertJsonPath('data.1.isSaved', 0);

        $this->actingAs($otherClient, 'web')
            ->getJson(route('client.rooms.compare'))
            ->assertOk()
            ->assertJsonPath('data.0.isSaved', 0)
            ->assertJsonPath('data.1.isSaved', 0);

        // Remove favorite then Undo by calling store again
        $this->actingAs($client, 'web')
            ->deleteJson(route('client.favorites.destroy', $roomA->id))
            ->assertOk()
            ->assertJsonPath('data.roomId', $roomA->id)
            ->assertJsonPath('data.isSaved', 0)
            ->assertJsonPath('data.totalSaved', 0);

        $this->actingAs($client, 'web')
            ->postJson(route('client.favorites.store', $roomA->id))
            ->assertOk()
            ->assertJsonPath('data.isSaved', 1)
            ->assertJsonPath('data.totalSaved', 1);
    }

    public function test_client_favorites_supports_filtering_sorting_and_default_six_per_page(): void
    {
        $client = User::factory()->create();

        $bedrooms = Category::factory()->create([
            'name' => ['ar' => 'غرف نوم', 'en' => 'Bedrooms'],
            'slug' => 'bedrooms',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $dining = Category::factory()->create([
            'name' => ['ar' => 'سفرة', 'en' => 'Dining'],
            'slug' => 'dining',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $verifiedShowroom = Showroom::factory()->create(['name' => 'Track Furniture Atelier']);
        ShowroomVerification::factory()->create([
            'showrooms_id' => $verifiedShowroom->id,
            'status' => VerificationStatus::APPROVED,
            'start_at' => now()->subDay(),
            'end_at' => now()->addMonth(),
        ]);

        $unverifiedShowroom = Showroom::factory()->create(['name' => 'Norhan Furniture']);

        $rooms = [];
        for ($i = 1; $i <= 7; $i++) {
            $isDining = $i === 7;
            $room = Room::factory()->published()->create([
                'showrooms_id' => $isDining ? $unverifiedShowroom->id : $verifiedShowroom->id,
                'category_id' => $isDining ? $dining->id : $bedrooms->id,
                'name' => $isDining ? 'سفرة مودرن ماربل 8 كراسي' : "غرفة نوم مودرن {$i}",
                'price' => $i === 6 ? 52500 : (20000 + ($i * 5000)),
                'discount_type' => $i === 6 ? DiscountType::FIXED : null,
                'discount_value' => $i === 6 ? 10500 : null,
            ]);

            RoomImage::factory()->create([
                'rooms_id' => $room->id,
                'is_primary' => true,
                'image_path' => "rooms/fav-{$i}.jpg",
            ]);

            if ($i === 7) {
                RoomComponent::factory()->create([
                    'rooms_id' => $room->id,
                    'name' => 'طاولة رخام مستورد',
                    'quantity' => 1,
                ]);
                Review::factory()->create([
                    'showrooms_id' => $unverifiedShowroom->id,
                    'reviewable_type' => 'room',
                    'reviewable_id' => $room->id,
                    'rating' => 5,
                    'status' => ReviewStatus::APPROVED,
                ]);
            }

            $client->favoriteRooms()->attach($room->id);
            $rooms[$i] = $room;
        }

        // Default list returns 6 per page sorted by latest saved, with dynamic filter options
        $response = $this->actingAs($client, 'web')
            ->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.favorites.index'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.totalSaved', 7)
            ->assertJsonPath('data.pagination.perPage', 6)
            ->assertJsonPath('data.pagination.total', 7)
            ->assertJsonPath('data.pagination.lastPage', 2)
            ->assertJsonCount(6, 'data.items')
            ->assertJsonCount(2, 'data.filters.categories')
            ->assertJsonCount(2, 'data.filters.showrooms')
            ->assertJsonPath('data.filters.categories.0.roomsCount', 6)
            ->assertJsonPath('data.filters.categories.1.roomsCount', 1)
            ->assertJsonPath('data.filters.showrooms.0.roomsCount', 1)
            ->assertJsonPath('data.filters.showrooms.1.roomsCount', 6)
            ->assertJsonPath('data.items.0.id', $rooms[7]->id)
            ->assertJsonPath('data.items.0.isSaved', 1)
            ->assertJsonPath('data.items.0.showroom.isVerified', 0)
            ->assertJsonPath('data.items.0.ratingAvg', 5)
            ->assertJsonPath('data.items.0.reviewsCount', 1)
            ->assertJsonPath('data.items.1.id', $rooms[6]->id)
            ->assertJsonPath('data.items.1.showroom.isVerified', 1)
            ->assertJsonPath('data.items.1.price', 52500)
            ->assertJsonPath('data.items.1.hasDiscount', 1)
            ->assertJsonPath('data.items.1.discountAmount', 10500)
            ->assertJsonPath('data.items.1.finalPrice', 42000)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'totalSaved',
                    'filters' => ['categories', 'showrooms'],
                    'items' => [
                        '*' => [
                            'id',
                            'name',
                            'description',
                            'image',
                            'isSaved',
                            'availabilityStatus' => ['value', 'name', 'label'],
                            'ratingAvg',
                            'reviewsCount',
                            'showroom' => ['id', 'name', 'isVerified'],
                            'category' => ['id', 'name'],
                            'price',
                            'finalPrice',
                            'hasDiscount',
                            'discountAmount',
                            'componentsSummary',
                        ],
                    ],
                    'pagination' => ['currentPage', 'lastPage', 'perPage', 'total'],
                ],
            ]);

        // Filter by category + search + showroomId
        $this->actingAs($client, 'web')
            ->getJson(route('client.favorites.index', [
                'categoryId' => $dining->id,
                'showroomId' => $unverifiedShowroom->id,
                'search' => 'ماربل',
            ]))
            ->assertOk()
            ->assertJsonPath('data.totalSaved', 7)
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $rooms[7]->id);

        // Multi-select showroomIds filter (comma-separated)
        $this->actingAs($client, 'web')
            ->getJson(route('client.favorites.index', [
                'showroomIds' => "{$verifiedShowroom->id},{$unverifiedShowroom->id}",
            ]))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 7);

        // Sort by price ascending & descending using effective final price
        $this->actingAs($client, 'web')
            ->getJson(route('client.favorites.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $rooms[1]->id);

        $this->actingAs($client, 'web')
            ->getJson(route('client.favorites.index', ['sort' => 'price_desc']))
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $rooms[7]->id);

        // Sort by rating descending puts rated room first
        $this->actingAs($client, 'web')
            ->getJson(route('client.favorites.index', ['sort' => 'rating_desc']))
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $rooms[7]->id);
    }
}
