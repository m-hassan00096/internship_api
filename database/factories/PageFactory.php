<?php

namespace Database\Factories;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    protected $model = Page::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => $this->faker->unique()->slug(2),
            'title' => [
                'ar' => $this->faker->word(),
                'en' => $this->faker->word(),
            ],
            'content' => [
                'documentCode' => 'DOC-2025-V1',
                'lastUpdatedDate' => '2025-05-18',
                'sections' => [
                    'ar' => [
                        [
                            'order' => 1,
                            'title' => '1. مقدمة',
                            'content' => $this->faker->paragraph(),
                        ],
                    ],
                    'en' => [
                        [
                            'order' => 1,
                            'title' => '1. Introduction',
                            'content' => $this->faker->paragraph(),
                        ],
                    ],
                ],
            ],
            'status' => PageStatus::ACTIVE,
        ];
    }
}
