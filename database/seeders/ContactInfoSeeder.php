<?php

namespace Database\Seeders;

use App\Models\ContactInfo;
use Illuminate\Database\Seeder;

class ContactInfoSeeder extends Seeder
{
    public function run(): void
    {
        ContactInfo::updateOrCreate(
            ['id' => 1],
            [
                'phone' => '+20 2 3344 5566',
                'whatsapp' => '+20 10 9876 5432',
                'email' => 'support@baytfolio.com',
                'working_hours' => 'من الأحد إلى الخميس - من 9:00 صباحاً حتى 6:00 مساءً (بتوقيت القاهرة)',
            ]
        );
    }
}
