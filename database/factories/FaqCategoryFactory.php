<?php

namespace Database\Factories;

use App\Models\FaqCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FaqCategory>
 */
class FaqCategoryFactory extends Factory
{
    protected $model = FaqCategory::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nameAr = $this->faker->words(2, true);
        $nameEn = $this->faker->words(2, true);

        return [
            'name' => [
                'ar' => $nameAr,
                'en' => $nameEn,
            ],
            'slug' => Str::slug($nameEn).'-'.$this->faker->unique()->numberBetween(100, 9999),
            'sort_order' => $this->faker->numberBetween(1, 10),
            'is_active' => true,
        ];
    }
}
