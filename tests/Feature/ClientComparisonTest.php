<?php

namespace Tests\Feature;

use App\Enums\RoomStatus;
use App\Enums\UserScope;
use App\Models\Category;
use App\Models\Room;
use App\Models\Showroom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientComparisonTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_compare_requires_room_ids_and_rejects_different_categories(): void
    {
        $this->getJson(route('client.rooms.compare'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['roomIds']);

        $bedrooms = Category::factory()->create([
            'name' => ['ar' => 'غرف نوم', 'en' => 'Bedrooms'],
            'slug' => 'bedrooms-cmp',
            'is_active' => true,
        ]);
        $kids = Category::factory()->create([
            'name' => ['ar' => 'غرف أطفال', 'en' => 'Kids Rooms'],
            'slug' => 'kids-cmp',
            'is_active' => true,
        ]);

        $showroom = Showroom::factory()->create();
        $bedroom = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $bedrooms->id,
        ]);
        $kidsRoom = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $kids->id,
        ]);

        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.rooms.compare', ['roomIds' => [$bedroom->id, $kidsRoom->id]]))
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_guest_and_non_client_cannot_mutate_saved_comparison_endpoints(): void
    {
        $this->postJson(route('client.comparisons.store', 1))->assertUnauthorized();
        $this->putJson(route('client.comparisons.sync'), ['roomIds' => [1]])->assertUnauthorized();
        $this->deleteJson(route('client.comparisons.destroy', 1))->assertUnauthorized();
        $this->deleteJson(route('client.comparisons.clear'))->assertUnauthorized();

        $vendor = User::factory()->create(['role' => UserScope::VENDOR]);

        $this->actingAs($vendor, 'web')
            ->postJson(route('client.comparisons.store', 1))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_client_can_persist_same_category_comparisons_and_fetch_via_single_compare_route(): void
    {
        $client = User::factory()->create();
        $token = $client->createToken('mobile-test', ['*'])->plainTextToken;

        $bedrooms = Category::factory()->create([
            'name' => ['ar' => 'غرف نوم رئيسية', 'en' => 'Master Bedrooms'],
            'slug' => 'master-bedrooms-saved',
            'is_active' => true,
        ]);
        $dining = Category::factory()->create([
            'name' => ['ar' => 'غرف سفرة', 'en' => 'Dining Rooms'],
            'slug' => 'dining-rooms-saved',
            'is_active' => true,
        ]);

        $showroom = Showroom::factory()->create();
        $room1 = Room::factory()->published()->create(['showrooms_id' => $showroom->id, 'category_id' => $bedrooms->id, 'price' => 90000]);
        $room2 = Room::factory()->published()->create(['showrooms_id' => $showroom->id, 'category_id' => $bedrooms->id, 'price' => 75000]);
        $room3 = Room::factory()->published()->create(['showrooms_id' => $showroom->id, 'category_id' => $bedrooms->id, 'price' => 82000]);
        $room4 = Room::factory()->published()->create(['showrooms_id' => $showroom->id, 'category_id' => $bedrooms->id, 'price' => 88000]);
        $room5 = Room::factory()->published()->create(['showrooms_id' => $showroom->id, 'category_id' => $bedrooms->id, 'price' => 95000]);
        $diningRoom = Room::factory()->published()->create(['showrooms_id' => $showroom->id, 'category_id' => $dining->id, 'price' => 45000]);
        $draftRoom = Room::factory()->create(['showrooms_id' => $showroom->id, 'category_id' => $bedrooms->id, 'status' => RoomStatus::DRAFT]);

        // Empty state initially via unified GET /rooms/compare without roomIds
        $this->withToken($token)
            ->getJson(route('client.rooms.compare'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(0, 'data');

        // Draft room rejected
        $this->withToken($token)
            ->postJson(route('client.comparisons.store', $draftRoom->id))
            ->assertNotFound();

        // Add 1st room
        $this->withToken($token)
            ->withHeader('Accept-Language', 'ar')
            ->postJson(route('client.comparisons.store', $room1->id))
            ->assertOk()
            ->assertJsonPath('data.count', 1)
            ->assertJsonPath('data.canCompare', false)
            ->assertJsonPath('data.category.id', $bedrooms->id)
            ->assertJsonPath('data.roomIds', [$room1->id])
            ->assertJsonPath('data.items.0.isLowestPrice', 0);

        // Duplicate add is idempotent
        $this->withToken($token)
            ->postJson(route('client.comparisons.store', $room1->id))
            ->assertOk()
            ->assertJsonPath('data.count', 1);

        // Different category rejected with 422
        $this->withToken($token)
            ->postJson(route('client.comparisons.store', $diningRoom->id))
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Add 2nd, 3rd, 4th rooms from same category
        $this->withToken($token)->postJson(route('client.comparisons.store', $room2->id))
            ->assertOk()
            ->assertJsonPath('data.count', 2)
            ->assertJsonPath('data.canCompare', true)
            ->assertJsonPath('data.items.0.isLowestPrice', 0)
            ->assertJsonPath('data.items.1.isLowestPrice', 1);

        $this->withToken($token)->postJson(route('client.comparisons.store', $room3->id))->assertOk();
        $this->withToken($token)->postJson(route('client.comparisons.store', $room4->id))
            ->assertOk()
            ->assertJsonPath('data.count', 4);

        // 5th room rejected with 422
        $this->withToken($token)
            ->postJson(route('client.comparisons.store', $room5->id))
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Persisted in database and returned on unified GET /rooms/compare (without roomIds)
        $this->assertDatabaseCount('comparisons', 4);

        $this->actingAs($client, 'web')
            ->getJson(route('client.rooms.compare'))
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.id', $room1->id)
            ->assertJsonPath('data.1.id', $room2->id)
            ->assertJsonPath('data.1.isLowestPrice', 1)
            ->assertJsonPath('data.2.id', $room3->id)
            ->assertJsonPath('data.3.id', $room4->id);

        // Remove single room
        $this->actingAs($client, 'web')
            ->deleteJson(route('client.comparisons.destroy', $room2->id))
            ->assertOk()
            ->assertJsonPath('data.count', 3)
            ->assertJsonPath('data.roomIds', [$room1->id, $room3->id, $room4->id]);

        // Sync fails when mixed categories are sent and preserves existing list
        $this->actingAs($client, 'web')
            ->putJson(route('client.comparisons.sync'), ['roomIds' => [$room1->id, $diningRoom->id]])
            ->assertStatus(422);

        $this->actingAs($client, 'web')
            ->getJson(route('client.rooms.compare'))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $room1->id)
            ->assertJsonPath('data.1.id', $room3->id)
            ->assertJsonPath('data.2.id', $room4->id);

        // Explicit roomIds still validates bounds even when authenticated
        $this->actingAs($client, 'web')
            ->getJson(route('client.rooms.compare', ['roomIds' => [$room1->id]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['roomIds']);

        // Clear all comparisons
        $this->actingAs($client, 'web')
            ->deleteJson(route('client.comparisons.clear'))
            ->assertOk()
            ->assertJsonPath('data.count', 0)
            ->assertJsonPath('data.canCompare', false)
            ->assertJsonPath('data.category', null)
            ->assertJsonPath('data.roomIds', []);

        $this->actingAs($client, 'web')
            ->getJson(route('client.rooms.compare'))
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Now dining room can be synced cleanly because comparison was cleared
        $this->actingAs($client, 'web')
            ->putJson(route('client.comparisons.sync'), ['roomIds' => [$diningRoom->id]])
            ->assertOk()
            ->assertJsonPath('data.count', 1)
            ->assertJsonPath('data.category.id', $dining->id)
            ->assertJsonPath('data.roomIds', [$diningRoom->id]);
    }

    public function test_unified_compare_route_prunes_unpublished_saved_rooms(): void
    {
        $client = User::factory()->create();
        $category = Category::factory()->create(['is_active' => true]);
        $showroom = Showroom::factory()->create();

        $roomA = Room::factory()->published()->create(['showrooms_id' => $showroom->id, 'category_id' => $category->id]);
        $roomB = Room::factory()->published()->create(['showrooms_id' => $showroom->id, 'category_id' => $category->id]);

        $this->actingAs($client, 'web')
            ->putJson(route('client.comparisons.sync'), ['roomIds' => [$roomA->id, $roomB->id]])
            ->assertOk()
            ->assertJsonPath('data.count', 2);

        // Room B gets unpublished later
        $roomB->update(['status' => RoomStatus::DRAFT]);

        $this->actingAs($client, 'web')
            ->getJson(route('client.rooms.compare'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $roomA->id);

        $this->assertDatabaseMissing('comparisons', [
            'user_id' => $client->id,
            'room_id' => $roomB->id,
        ]);
    }
}
