<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Room;
use App\Models\Showroom;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_fetch_active_categories_with_counts_localized_names_and_top_tags(): void
    {
        $bedrooms = Category::factory()->create([
            'name' => ['ar' => 'غرف النوم', 'en' => 'Master Suites & Ensembles'],
            'slug' => 'bedrooms',
            'image_path' => 'categories/bedrooms.jpg',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $dining = Category::factory()->create([
            'name' => ['ar' => 'غرف السفرة والطعام', 'en' => 'Dining Rooms'],
            'slug' => 'dining-rooms',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        Category::factory()->create([
            'name' => ['ar' => 'قسم معطل', 'en' => 'Inactive Category'],
            'slug' => 'inactive',
            'is_active' => false,
            'sort_order' => 0,
        ]);

        $activeShowroom = Showroom::factory()->create();
        $suspendedShowroom = Showroom::factory()->suspended()->create();

        $room1 = Room::factory()->published()->create([
            'showrooms_id' => $activeShowroom->id,
            'category_id' => $bedrooms->id,
        ]);
        $room2 = Room::factory()->published()->create([
            'showrooms_id' => $activeShowroom->id,
            'category_id' => $bedrooms->id,
        ]);

        // Draft and suspended-showroom rooms must not be counted
        $draftRoom = Room::factory()->create([
            'showrooms_id' => $activeShowroom->id,
            'category_id' => $bedrooms->id,
        ]);
        Room::factory()->published()->create([
            'showrooms_id' => $suspendedShowroom->id,
            'category_id' => $dining->id,
        ]);

        // 4 active tags + 1 inactive tag on published rooms in bedrooms
        $tags = [];
        for ($i = 1; $i <= 4; $i++) {
            $tags[$i] = Tag::factory()->create([
                'name' => ['ar' => "وسم {$i}", 'en' => "Tag {$i}"],
                'slug' => "tag-{$i}",
                'is_active' => true,
            ]);
            $room1->tags()->attach($tags[$i]->id);
        }
        $room2->tags()->attach($tags[4]->id);

        $inactiveTag = Tag::factory()->create(['is_active' => false]);
        $room1->tags()->attach($inactiveTag->id);

        $draftOnlyTag = Tag::factory()->create(['is_active' => true]);
        $draftRoom->tags()->attach($draftOnlyTag->id);

        // Arabic response
        $response = $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.categories.index'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.totalRoomsCount', 2)
            ->assertJsonCount(2, 'data.categories')
            ->assertJsonPath('data.categories.0.id', $bedrooms->id)
            ->assertJsonPath('data.categories.0.name', 'غرف النوم')
            ->assertJsonPath('data.categories.0.englishName', 'Master Suites & Ensembles')
            ->assertJsonPath('data.categories.0.slug', 'bedrooms')
            ->assertJsonPath('data.categories.0.roomsCount', 2)
            ->assertJsonCount(3, 'data.categories.0.tags')
            ->assertJsonPath('data.categories.0.tags.0.id', $tags[4]->id)
            ->assertJsonPath('data.categories.0.extraTagsCount', 1)
            ->assertJsonPath('data.categories.1.id', $dining->id)
            ->assertJsonPath('data.categories.1.roomsCount', 0)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'totalRoomsCount',
                    'categories' => [
                        '*' => [
                            'id',
                            'name',
                            'englishName',
                            'slug',
                            'image',
                            'roomsCount',
                            'tags',
                            'extraTagsCount',
                        ],
                    ],
                ],
            ]);

        // English localization keeps localized names in English
        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('client.categories.index'))
            ->assertOk()
            ->assertJsonPath('data.categories.0.name', 'Master Suites & Ensembles')
            ->assertJsonPath('data.categories.0.tags.0.name', 'Tag 4');

        // Search filters categories by Arabic, English, or slug
        $this->getJson(route('client.categories.index', ['search' => 'نوم']))
            ->assertOk()
            ->assertJsonCount(1, 'data.categories')
            ->assertJsonPath('data.categories.0.id', $bedrooms->id);

        $this->getJson(route('client.categories.index', ['search' => 'Dining']))
            ->assertOk()
            ->assertJsonCount(1, 'data.categories')
            ->assertJsonPath('data.categories.0.id', $dining->id);
    }
}
