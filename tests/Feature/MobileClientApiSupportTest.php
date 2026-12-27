<?php

namespace Tests\Feature;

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
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileClientApiSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_client_can_use_sanctum_token_across_protected_client_endpoints(): void
    {
        $showroom = Showroom::factory()->create(['status' => ShowroomStatus::ACTIVE]);
        $category = Category::factory()->create(['is_active' => true]);
        $room = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'price' => 15000,
        ]);

        $client = User::factory()->create([
            'role' => UserScope::CLIENT,
            'user_active' => UserActive::ACTIVE,
            'phone' => '+201055511122',
        ]);
        $token = $client->createToken('mobile-client')->plainTextToken;

        $this->withToken($token)
            ->getJson(route('client.profile.show'))
            ->assertOk()
            ->assertJsonPath('data.phone', '+201055511122');

        $this->withToken($token)
            ->postJson(route('client.favorites.store', $room->id))
            ->assertOk()
            ->assertJsonPath('data.isSaved', 1);

        $this->withToken($token)
            ->getJson(route('client.rooms.show', $room->id))
            ->assertOk()
            ->assertJsonPath('data.isSaved', 1);

        $this->withToken($token)
            ->postJson(route('client.my-home.spaces.store'), [
                'name' => 'Master Bedroom',
                'categoryId' => $category->id,
                'roomId' => $room->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.summary.readiness.totalSpaces', 1);

        $this->withToken($token)
            ->deleteJson(route('client.profile.destroy'))
            ->assertOk();

        $this->assertSoftDeleted('users', ['id' => $client->id]);
    }

    public function test_package_cards_and_details_include_pieces_count_and_warranties(): void
    {
        $showroom = Showroom::factory()->create(['status' => ShowroomStatus::ACTIVE]);
        $category = Category::factory()->create(['is_active' => true]);

        $room1 = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'price' => 20000,
            'warranty' => '5 years',
        ]);
        RoomComponent::factory()->create(['rooms_id' => $room1->id, 'quantity' => 3]);
        RoomComponent::factory()->create(['rooms_id' => $room1->id, 'quantity' => 2]);

        $room2 = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'price' => 10000,
            'warranty' => '3 years',
        ]);
        RoomComponent::factory()->create(['rooms_id' => $room2->id, 'quantity' => 4]);

        $package = Package::factory()->create([
            'showrooms_id' => $showroom->id,
            'status' => PackageStatus::PUBLISHED,
            'price' => 25000,
            'published_at' => now(),
        ]);
        $package->rooms()->attach([$room1->id, $room2->id]);

        $this->getJson(route('client.packages.index'))
            ->assertOk()
            ->assertJsonPath('data.items.0.piecesCount', 9)
            ->assertJsonCount(2, 'data.items.0.warranties');

        $this->getJson(route('client.packages.show', $package->id))
            ->assertOk()
            ->assertJsonPath('data.piecesCount', 9)
            ->assertJsonPath('data.rooms.0.piecesCount', 5)
            ->assertJsonPath('data.rooms.1.piecesCount', 4);
    }

    public function test_reviews_include_breakdown_my_review_and_support_update_and_delete(): void
    {
        $showroom = Showroom::factory()->create(['status' => ShowroomStatus::ACTIVE]);
        $category = Category::factory()->create(['is_active' => true]);
        $room = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'status' => RoomStatus::PUBLISHED,
        ]);

        $otherClient = User::factory()->create(['role' => UserScope::CLIENT, 'user_active' => UserActive::ACTIVE]);
        Review::factory()->create([
            'user_id' => $otherClient->id,
            'showrooms_id' => $showroom->id,
            'reviewable_type' => 'room',
            'reviewable_id' => $room->id,
            'rating' => 5,
            'status' => ReviewStatus::APPROVED,
        ]);

        $client = User::factory()->create(['role' => UserScope::CLIENT, 'user_active' => UserActive::ACTIVE]);
        $token = $client->createToken('mobile-client')->plainTextToken;

        $myRoomReview = Review::factory()->create([
            'user_id' => $client->id,
            'showrooms_id' => $showroom->id,
            'reviewable_type' => 'room',
            'reviewable_id' => $room->id,
            'rating' => 3,
            'comment' => 'Initial comment',
            'status' => ReviewStatus::REJECTED,
            'reject_reason' => 'Needs more details',
        ]);

        $this->withToken($token)
            ->getJson(route('client.rooms.show', $room->id))
            ->assertOk()
            ->assertJsonPath('data.ratingBreakdown.0.rating', 5)
            ->assertJsonPath('data.ratingBreakdown.0.percentage', 100)
            ->assertJsonPath('data.myReview.id', $myRoomReview->id)
            ->assertJsonPath('data.myReview.status.name', 'REJECTED')
            ->assertJsonPath('data.myReview.rejectReason', 'Needs more details');

        $this->withToken($token)
            ->putJson(route('client.reviews.update', $myRoomReview->id), [
                'rating' => 5,
                'comment' => 'Updated detailed review comment',
            ])
            ->assertOk()
            ->assertJsonPath('data.rating', 5)
            ->assertJsonPath('data.status.name', 'PENDING')
            ->assertJsonPath('data.rejectReason', null);

        $this->withToken($token)
            ->deleteJson(route('client.reviews.destroy', $myRoomReview->id))
            ->assertOk();

        $this->assertDatabaseMissing('reviews', ['id' => $myRoomReview->id]);
    }

    public function test_mobile_login_returns_user_name_and_avatar_url(): void
    {
        $client = User::factory()->create([
            'name' => 'أحمد العميل',
            'email' => 'mobile.name@example.com',
            'phone' => '01012349988',
            'password' => 'SecretPass123!',
            'avatar' => 'avatars/clients/ahmed.png',
            'role' => UserScope::CLIENT,
            'user_active' => UserActive::ACTIVE,
        ]);

        $this->postJson('/api/v1/mobile/auth/login', [
            'login' => $client->email,
            'password' => 'SecretPass123!',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.name', 'أحمد العميل')
            ->assertJsonPath('data.user.avatar', url('/storage/avatars/clients/ahmed.png'))
            ->assertJsonPath('data.user.email', 'mobile.name@example.com')
            ->assertJsonPath('data.user.phone', '01012349988')
            ->assertJsonPath('data.user.role', UserScope::CLIENT->value);
    }
}
