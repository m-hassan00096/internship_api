<?php

namespace Tests\Feature;

use App\Enums\PackageStatus;
use App\Enums\UserScope;
use App\Models\Category;
use App\Models\HomeSpace;
use App\Models\Package;
use App\Models\Room;
use App\Models\RoomImage;
use App\Models\Showroom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientMyHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_non_client_cannot_access_my_home_endpoints(): void
    {
        $this->getJson(route('client.my-home.show'))->assertUnauthorized();
        $this->putJson(route('client.my-home.update'), ['budget' => 250000])->assertUnauthorized();
        $this->postJson(route('client.my-home.spaces.store'), ['name' => 'غرفة نوم'])->assertUnauthorized();
        $this->putJson(route('client.my-home.spaces.update', 1), ['name' => 'تعديل'])->assertUnauthorized();
        $this->deleteJson(route('client.my-home.spaces.room.destroy', 1))->assertUnauthorized();
        $this->deleteJson(route('client.my-home.spaces.destroy', 1))->assertUnauthorized();

        $vendor = User::factory()->create(['role' => UserScope::VENDOR]);

        $this->actingAs($vendor, 'web')
            ->getJson(route('client.my-home.show'))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_client_initializes_default_plan_and_can_update_name_and_budget(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client, 'web')
            ->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.my-home.show'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.plan.name', 'بيتي الجديد')
            ->assertJsonPath('data.plan.hasBudget', 0)
            ->assertJsonPath('data.plan.budget', null)
            ->assertJsonPath('data.summary.hasBudget', 0)
            ->assertJsonPath('data.summary.selectedTotal', 0)
            ->assertJsonPath('data.summary.exceededAmount', 0)
            ->assertJsonPath('data.summary.isWithinBudget', 1)
            ->assertJsonPath('data.summary.readiness.completedSpaces', 0)
            ->assertJsonPath('data.summary.readiness.totalSpaces', 0)
            ->assertJsonPath('data.priceAlerts', [])
            ->assertJsonPath('data.spaces', []);

        $this->actingAs($client, 'web')
            ->withHeader('Accept-Language', 'ar')
            ->putJson(route('client.my-home.update'), [
                'name' => 'شقة التجمع الخامس',
                'budget' => 300000,
            ])
            ->assertOk()
            ->assertJsonPath('data.plan.name', 'شقة التجمع الخامس')
            ->assertJsonPath('data.plan.hasBudget', 1)
            ->assertJsonPath('data.plan.budget', 300000)
            ->assertJsonPath('data.summary.hasBudget', 1)
            ->assertJsonPath('data.summary.estimatedBudget', 300000)
            ->assertJsonPath('data.summary.remainingBudget', 300000)
            ->assertJsonPath('data.summary.exceededAmount', 0)
            ->assertJsonPath('data.summary.isWithinBudget', 1);

        // Removing budget ({"budget": null}) clears limit cleanly without over-budget warning
        $this->actingAs($client, 'web')
            ->putJson(route('client.my-home.update'), ['budget' => null])
            ->assertOk()
            ->assertJsonPath('data.plan.hasBudget', 0)
            ->assertJsonPath('data.plan.budget', null)
            ->assertJsonPath('data.summary.hasBudget', 0)
            ->assertJsonPath('data.summary.remainingBudget', null)
            ->assertJsonPath('data.summary.exceededAmount', 0)
            ->assertJsonPath('data.summary.isWithinBudget', 1);
    }

    public function test_client_my_home_computes_budget_alerts_recommendations_and_packages(): void
    {
        $client = User::factory()->create();

        $bedrooms = Category::factory()->create([
            'name' => ['ar' => 'غرف النوم', 'en' => 'Bedrooms'],
            'slug' => 'bedrooms',
            'is_active' => true,
        ]);

        $salon = Category::factory()->create([
            'name' => ['ar' => 'صالونات', 'en' => 'Salons'],
            'slug' => 'salons',
            'is_active' => true,
        ]);

        $showroomA = Showroom::factory()->create(['name' => 'Track Atelier']);
        $showroomB = Showroom::factory()->create(['name' => 'Norhan Furniture']);

        $masterRoom = Room::factory()->published()->create([
            'showrooms_id' => $showroomA->id,
            'category_id' => $bedrooms->id,
            'name' => 'غرفة نوم ميلانو كونسيبت',
            'price' => 100000,
        ]);
        RoomImage::factory()->create(['rooms_id' => $masterRoom->id, 'is_primary' => true]);

        $affordableSalon = Room::factory()->published()->create([
            'showrooms_id' => $showroomB->id,
            'category_id' => $salon->id,
            'name' => 'صالون استوديو إيليت',
            'price' => 42000,
        ]);

        $expensiveSalon = Room::factory()->published()->create([
            'showrooms_id' => $showroomB->id,
            'category_id' => $salon->id,
            'name' => 'صالون فوق الميزانية',
            'price' => 250000,
        ]);

        $package = Package::factory()->create([
            'showrooms_id' => $showroomA->id,
            'name' => 'باقة النخبة المتكاملة',
            'price' => 245000,
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now(),
        ]);

        // 1. Set plan budget to 160,000
        $this->actingAs($client, 'web')
            ->putJson(route('client.my-home.update'), ['budget' => 160000])
            ->assertOk();

        // 2. Add completed bedroom space (100,000) + empty salon space + custom empty space
        $this->actingAs($client, 'web')
            ->postJson(route('client.my-home.spaces.store'), [
                'name' => 'غرفة نوم ماستر',
                'categoryId' => $bedrooms->id,
                'roomId' => $masterRoom->id,
            ])
            ->assertOk();

        $this->actingAs($client, 'web')
            ->postJson(route('client.my-home.spaces.store'), [
                'name' => 'صالون الاستقبال',
                'categoryId' => $salon->id,
            ])
            ->assertOk();

        $overview = $this->actingAs($client, 'web')
            ->postJson(route('client.my-home.spaces.store'), [
                'name' => 'ركن القراءة والتراس',
            ])
            ->assertOk();

        // Budget calculations, readiness, showroom diversity, smart recommendations & suggested packages
        $overview->assertJsonPath('data.summary.estimatedBudget', 160000)
            ->assertJsonPath('data.summary.selectedTotal', 100000)
            ->assertJsonPath('data.summary.remainingBudget', 60000)
            ->assertJsonPath('data.summary.isWithinBudget', 1)
            ->assertJsonPath('data.summary.coveragePercentage', 62.5)
            ->assertJsonPath('data.summary.readiness.completedSpaces', 1)
            ->assertJsonPath('data.summary.readiness.totalSpaces', 3)
            ->assertJsonPath('data.summary.readiness.emptySpaces', 2)
            ->assertJsonPath('data.summary.showroomsDiversity.count', 1)
            ->assertJsonPath('data.summary.showroomsDiversity.names.0', 'Track Atelier')
            ->assertJsonPath('data.smartRecommendations.targetSpace.name', 'صالون الاستقبال')
            ->assertJsonCount(1, 'data.smartRecommendations.rooms')
            ->assertJsonPath('data.smartRecommendations.rooms.0.id', $affordableSalon->id)
            ->assertJsonPath('data.smartRecommendations.rooms.0.budgetSavingsAfterSelection', 18000)
            ->assertJsonCount(1, 'data.suggestedPackages')
            ->assertJsonPath('data.suggestedPackages.0.id', $package->id);

        // Showroom decreases masterRoom price from 100,000 -> 95,000 -> triggers live price alert
        $masterRoom->update(['price' => 95000]);

        $this->actingAs($client, 'web')
            ->getJson(route('client.my-home.show'))
            ->assertOk()
            ->assertJsonPath('data.summary.selectedTotal', 95000)
            ->assertJsonPath('data.summary.remainingBudget', 65000)
            ->assertJsonCount(1, 'data.priceAlerts')
            ->assertJsonPath('data.priceAlerts.0.roomId', $masterRoom->id)
            ->assertJsonPath('data.priceAlerts.0.previousPrice', 100000)
            ->assertJsonPath('data.priceAlerts.0.currentPrice', 95000)
            ->assertJsonPath('data.priceAlerts.0.difference', 5000)
            ->assertJsonPath('data.priceAlerts.0.direction', 'decreased');

        // Assign affordableSalon to the salon space (total = 137,000, within 160,000)
        $salonSpaceId = HomeSpace::query()->where('name', 'صالون الاستقبال')->value('id');

        $this->actingAs($client, 'web')
            ->putJson(route('client.my-home.spaces.update', $salonSpaceId), [
                'roomId' => $affordableSalon->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.summary.selectedTotal', 137000)
            ->assertJsonPath('data.summary.readiness.completedSpaces', 2)
            ->assertJsonPath('data.summary.showroomsDiversity.count', 2);

        // Lower budget to 120,000 to verify restrained over-budget exceededAmount (17,000) without blocking
        $this->actingAs($client, 'web')
            ->putJson(route('client.my-home.update'), ['budget' => 120000])
            ->assertOk()
            ->assertJsonPath('data.summary.selectedTotal', 137000)
            ->assertJsonPath('data.summary.remainingBudget', -17000)
            ->assertJsonPath('data.summary.exceededAmount', 17000)
            ->assertJsonPath('data.summary.isWithinBudget', 0);

        // Clear room from space then delete space
        $this->actingAs($client, 'web')
            ->deleteJson(route('client.my-home.spaces.room.destroy', $salonSpaceId))
            ->assertOk()
            ->assertJsonPath('data.summary.selectedTotal', 95000)
            ->assertJsonPath('data.summary.readiness.completedSpaces', 1);

        $this->actingAs($client, 'web')
            ->deleteJson(route('client.my-home.spaces.destroy', $salonSpaceId))
            ->assertOk()
            ->assertJsonPath('data.summary.readiness.totalSpaces', 2);
    }

    public function test_client_cannot_access_other_users_space_or_assign_unavailable_room(): void
    {
        $owner = User::factory()->create();
        $otherClient = User::factory()->create();

        $showroom = Showroom::factory()->create();
        $draftRoom = Room::factory()->create(['showrooms_id' => $showroom->id]);

        $this->actingAs($owner, 'web')
            ->postJson(route('client.my-home.spaces.store'), ['name' => 'غرفة نوم'])
            ->assertOk();

        $ownerSpaceId = HomeSpace::query()->value('id');

        // Other client gets 404 when trying to mutate owner's space
        $this->actingAs($otherClient, 'web')
            ->putJson(route('client.my-home.spaces.update', $ownerSpaceId), ['name' => 'اختراق'])
            ->assertNotFound();

        $this->actingAs($otherClient, 'web')
            ->deleteJson(route('client.my-home.spaces.destroy', $ownerSpaceId))
            ->assertNotFound();

        // Owner cannot assign unpublished room
        $this->actingAs($owner, 'web')
            ->putJson(route('client.my-home.spaces.update', $ownerSpaceId), ['roomId' => $draftRoom->id])
            ->assertNotFound();

        // Owner cannot assign a room from a different category when space has a category assigned
        $bedrooms = Category::factory()->create(['is_active' => true]);
        $dining = Category::factory()->create(['is_active' => true]);
        $diningRoom = Room::factory()->published()->create(['showrooms_id' => $showroom->id, 'category_id' => $dining->id]);

        $this->actingAs($owner, 'web')
            ->postJson(route('client.my-home.spaces.store'), [
                'name' => 'غرفة نوم ماستر',
                'categoryId' => $bedrooms->id,
                'roomId' => $diningRoom->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['roomId']);

        $this->actingAs($owner, 'web')
            ->postJson(route('client.my-home.spaces.store'), [
                'name' => 'غرفة نوم ماستر',
                'categoryId' => $bedrooms->id,
            ])
            ->assertOk();

        $bedroomSpaceId = HomeSpace::query()->where('category_id', $bedrooms->id)->value('id');

        $this->actingAs($owner, 'web')
            ->putJson(route('client.my-home.spaces.update', $bedroomSpaceId), ['roomId' => $diningRoom->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['roomId']);
    }
}
