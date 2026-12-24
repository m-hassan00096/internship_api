<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class DemoMediaSeeder extends Seeder
{
    /**
     * Map of public storage paths referenced by seeders to tracked asset filenames.
     *
     * @var array<string, string>
     */
    public const ASSET_MAP = [
        // Categories
        'categories/bedrooms.jpg' => 'bedroom.jpg',
        'categories/living.jpg' => 'living.jpg',
        'categories/dining.jpg' => 'dining.jpg',
        'categories/kids.jpg' => 'kids.jpg',
        'categories/salons.jpg' => 'salon.jpg',

        // Demo rooms
        'rooms/demo-milano.jpg' => 'bedroom.jpg',
        'rooms/demo-loft.jpg' => 'living.jpg',
        'rooms/demo-dining.jpg' => 'dining.jpg',
        'rooms/demo-kids.jpg' => 'kids.jpg',
        'rooms/demo-salon.jpg' => 'salon.jpg',
        'rooms/office.jpg' => 'living.jpg',
        'rooms/kids.jpg' => 'kids.jpg',

        // Demo packages
        'packages/demo-elegance.jpg' => 'package-elegance.jpg',
        'packages/demo-reception.jpg' => 'salon.jpg',

        // Demo showrooms
        'showrooms/track-logo.png' => 'track-logo.png',
        'showrooms/track-cover.jpg' => 'package-elegance.jpg',
        'showrooms/norhan-logo.png' => 'norhan-logo.png',
        'showrooms/norhan-cover.jpg' => 'salon.jpg',

        // Default showroom seeder media
        'showrooms/logos/sample.png' => 'sample-logo.png',
        'showrooms/covers/sample.png' => 'sample-cover.png',
    ];

    /**
     * Publish tracked demo media assets onto the public storage disk.
     */
    public function run(): void
    {
        $assetsDir = database_path('seeders/assets');
        $disk = Storage::disk('public');

        foreach (self::ASSET_MAP as $targetPath => $sourceFile) {
            $sourcePath = $assetsDir.DIRECTORY_SEPARATOR.$sourceFile;

            if (! File::exists($sourcePath)) {
                continue;
            }

            $disk->put($targetPath, File::get($sourcePath));
        }
    }
}
