<?php

namespace Tests\Feature;

use Database\Seeders\DemoMediaSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoMediaSeederTest extends TestCase
{
    public function test_demo_media_seeder_publishes_all_configured_assets_to_public_disk(): void
    {
        Storage::fake('public');

        $this->seed(DemoMediaSeeder::class);

        foreach (array_keys(DemoMediaSeeder::ASSET_MAP) as $path) {
            Storage::disk('public')->assertExists($path);
        }
    }
}
