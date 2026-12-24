<?php

namespace Database\Seeders;

use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            BusinessTypeSeeder::class,
            CategorySeeder::class,
            TagSeeder::class,
            ShowroomSeeder::class,
            PromotionTypeSeeder::class,
            ReviewSeeder::class,
            PackageSeeder::class,
            ContactInfoSeeder::class,
            PageSeeder::class,
            FaqSeeder::class,
        ]);

        User::firstOrCreate(
            ['email' => 'client@example.com'],
            [
                'name' => 'كريم عبد المجيد',
                'phone' => '01000000001',
                'password' => 'password123',
                'role' => UserScope::CLIENT,
                'user_active' => UserActive::ACTIVE,
            ]
        );

        $this->call([
            ClientPortalDemoSeeder::class,
            AdminSettingsAndAuditLogsSeeder::class,
        ]);
    }
}
