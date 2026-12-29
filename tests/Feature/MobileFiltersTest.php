<?php

namespace Tests\Feature;

use App\Enums\PackageStatus;
use App\Enums\RoomAvailabilityStatus;
use App\Models\Category;
use App\Models\Package;
use App\Models\Room;
use App\Models\Showroom;
use App\Models\ShowroomBranch;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_filters_endpoint_returns_all_or_specific_filter_sections(): void
    {
        $category = Category::factory()->create([
            'name' => ['ar' => 'غرف نوم', 'en' => 'Bedrooms'],
            'slug' => 'bedrooms-mobile',
            'is_active' => true,
        ]);
        $tag = Tag::factory()->create([
            'name' => ['ar' => 'مودرن', 'en' => 'Modern'],
            'slug' => 'modern-mobile',
            'is_active' => true,
        ]);

        $showroom = Showroom::factory()->create(['name' => 'Track Furniture']);
        ShowroomBranch::factory()->create([
            'showrooms_id' => $showroom->id,
            'city' => 'القاهرة',
            'address' => 'التجمع الخامس',
            'is_main' => true,
            'is_active' => true,
        ]);

        $room = Room::factory()->published()->create([
            'showrooms_id' => $showroom->id,
            'category_id' => $category->id,
            'price' => 50000,
            'availability_status' => RoomAvailabilityStatus::AVAILABLE,
        ]);
        $room->tags()->attach($tag->id);

        $package = Package::factory()->create([
            'showrooms_id' => $showroom->id,
            'status' => PackageStatus::PUBLISHED,
            'price' => 120000,
            'published_at' => now(),
        ]);
        $package->rooms()->attach($room->id);

        // Default (all)
        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('mobile.filters'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.rooms.totalShowroomsCount', 1)
            ->assertJsonPath('data.rooms.totalRoomsCount', 1)
            ->assertJsonPath('data.rooms.tags.0.id', $tag->id)
            ->assertJsonPath('data.rooms.categories.0.id', $category->id)
            ->assertJsonPath('data.packages.showrooms.0.id', $showroom->id)
            ->assertJsonPath('data.packages.budgetRanges.0', 'all')
            ->assertJsonPath('data.showrooms.totalShowroomsCount', 1)
            ->assertJsonPath('data.showrooms.cities.0', 'القاهرة');

        // Specific `type` keys
        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('mobile.filters', ['type' => 'tags']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $tag->id)
            ->assertJsonPath('data.0.slug', 'modern-mobile')
            ->assertJsonPath('data.0.roomsCount', 1);

        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('mobile.filters', ['type' => 'categories']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $category->id);

        $this->getJson(route('mobile.filters', ['type' => 'cities']))
            ->assertOk()
            ->assertJsonPath('data.0', 'القاهرة');

        $this->getJson(route('mobile.filters', ['type' => 'areas']))
            ->assertOk()
            ->assertJsonPath('data.0', 'التجمع الخامس');

        $this->getJson(route('mobile.filters', ['type' => 'priceRange']))
            ->assertOk()
            ->assertJsonPath('data.min', 50000)
            ->assertJsonPath('data.max', 50000);

        $this->getJson(route('mobile.filters', ['type' => 'availabilityStatuses']))
            ->assertOk()
            ->assertJsonPath('data.0.value', RoomAvailabilityStatus::AVAILABLE->value);

        $this->getJson(route('mobile.filters', ['type' => 'rooms']))
            ->assertOk()
            ->assertJsonMissingPath('data.packages')
            ->assertJsonPath('data.totalRoomsCount', 1);

        $this->getJson(route('mobile.filters', ['type' => 'packages']))
            ->assertOk()
            ->assertJsonMissingPath('data.rooms')
            ->assertJsonPath('data.showrooms.0.id', $showroom->id);

        $this->getJson(route('mobile.filters', ['type' => 'showrooms']))
            ->assertOk()
            ->assertJsonMissingPath('data.rooms')
            ->assertJsonPath('data.totalShowroomsCount', 1);

        // Invalid type rejected cleanly
        $this->getJson(route('mobile.filters', ['type' => 'invalid']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type']);
    }
}
