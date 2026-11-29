<?php

namespace Database\Factories;

use App\Models\ContactInfo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactInfo>
 */
class ContactInfoFactory extends Factory
{
    protected $model = ContactInfo::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'phone' => '+20 2 3344 5566',
            'whatsapp' => '+20 10 9876 5432',
            'email' => 'support@baytfolio.com',
            'working_hours' => 'من الأحد إلى الخميس - من 9:00 صباحاً حتى 6:00 مساءً (بتوقيت القاهرة)',
        ];
    }
}
