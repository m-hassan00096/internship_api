<?php

namespace Database\Factories;

use App\Enums\FaqStatus;
use App\Models\Faq;
use App\Models\FaqCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Faq>
 */
class FaqFactory extends Factory
{
    protected $model = Faq::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'faq_category_id' => FaqCategory::factory(),
            'question' => [
                'ar' => $this->faker->sentence().'؟',
                'en' => $this->faker->sentence().'?',
            ],
            'answer' => [
                'ar' => $this->faker->paragraph(),
                'en' => $this->faker->paragraph(),
            ],
            'sort_order' => $this->faker->numberBetween(1, 20),
            'status' => FaqStatus::ACTIVE,
        ];
    }
}
