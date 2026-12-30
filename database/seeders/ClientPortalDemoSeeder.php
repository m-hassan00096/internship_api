<?php

namespace Database\Seeders;

use App\Enums\ContractStatus;
use App\Enums\DiscountType;
use App\Enums\PackageStatus;
use App\Enums\PromotionStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoomAvailabilityStatus;
use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Enums\VerificationStatus;
use App\Models\BusinessType;
use App\Models\Category;
use App\Models\HomePlan;
use App\Models\HomeSpace;
use App\Models\Package;
use App\Models\Promotion;
use App\Models\PromotionType;
use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\Room;
use App\Models\RoomComponent;
use App\Models\RoomComponentAttribute;
use App\Models\RoomImage;
use App\Models\Showroom;
use App\Models\ShowroomBranch;
use App\Models\ShowroomContract;
use App\Models\ShowroomVerification;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClientPortalDemoSeeder extends Seeder
{
    /**
     * Seed rich, idempotent demo data covering all Client portal screens.
     */
    public function run(): void
    {
        $this->call(DemoMediaSeeder::class);
        $this->seedCategoryImages();
        [$trackShowroom, $norhanShowroom, $vendorOwner] = $this->seedDemoShowrooms();
        $rooms = $this->seedDemoRooms($trackShowroom, $norhanShowroom);
        $this->seedDemoPackages($trackShowroom, $norhanShowroom, $rooms, $vendorOwner);
        $this->seedDemoClientProfiles($trackShowroom, $norhanShowroom, $rooms);
    }

    private function seedCategoryImages(): void
    {
        $categoryImages = [
            'master-bedrooms' => 'categories/bedrooms.jpg',
            'living-rooms' => 'categories/living.jpg',
            'dining-rooms' => 'categories/dining.jpg',
            'kids-rooms' => 'categories/kids.jpg',
            'salons-corners' => 'categories/salons.jpg',
        ];

        foreach ($categoryImages as $slug => $path) {
            Category::query()
                ->where('slug', $slug)
                ->whereNull('image_path')
                ->update(['image_path' => $path]);
        }
    }

    /**
     * @return array{Showroom, Showroom, User}
     */
    private function seedDemoShowrooms(): array
    {
        $businessTypeId = BusinessType::query()->value('id') ?? 1;

        $vendorTrack = User::firstOrCreate(
            ['email' => 'demo.track@baytfolio.com'],
            [
                'name' => 'Track Furniture Owner',
                'phone' => '01088880001',
                'password' => 'password123',
                'role' => UserScope::VENDOR,
                'user_active' => UserActive::ACTIVE,
                'email_verified_at' => now(),
            ]
        );

        $vendorNorhan = User::firstOrCreate(
            ['email' => 'demo.norhan@baytfolio.com'],
            [
                'name' => 'Norhan Furniture Owner',
                'phone' => '01088880002',
                'password' => 'password123',
                'role' => UserScope::VENDOR,
                'user_active' => UserActive::ACTIVE,
                'email_verified_at' => now(),
            ]
        );

        $track = Showroom::firstOrCreate(
            ['slug' => 'track-furniture-atelier'],
            [
                'user_id' => $vendorTrack->id,
                'business_type_id' => $businessTypeId,
                'name' => 'Track Furniture Atelier',
                'bio' => 'معرض رائد في تصميم وتنفيذ الأثاث المعماري الحديث بخامات زان طبيعي مضمونة.',
                'logo' => 'showrooms/track-logo.png',
                'cover_image' => 'showrooms/track-cover.jpg',
                'phone' => '+20222223333',
                'whatsapp' => '+201011112222',
                'status' => ShowroomStatus::ACTIVE,
            ]
        );
        if (empty($track->logo) || empty($track->cover_image)) {
            $track->update([
                'logo' => $track->logo ?? 'showrooms/track-logo.png',
                'cover_image' => $track->cover_image ?? 'showrooms/track-cover.jpg',
            ]);
        }

        $norhan = Showroom::firstOrCreate(
            ['slug' => 'norhan-furniture-demo'],
            [
                'user_id' => $vendorNorhan->id,
                'business_type_id' => $businessTypeId,
                'name' => 'Norhan Furniture',
                'bio' => 'تشكيلات سفرة وصالونات عصرية وكلاسيك بتصميمات متكاملة.',
                'logo' => 'showrooms/norhan-logo.png',
                'cover_image' => 'showrooms/norhan-cover.jpg',
                'phone' => '+20233334444',
                'whatsapp' => '+201022223333',
                'status' => ShowroomStatus::ACTIVE,
            ]
        );
        if (empty($norhan->logo) || empty($norhan->cover_image)) {
            $norhan->update([
                'logo' => $norhan->logo ?? 'showrooms/norhan-logo.png',
                'cover_image' => $norhan->cover_image ?? 'showrooms/norhan-cover.jpg',
            ]);
        }

        ShowroomBranch::firstOrCreate(
            ['showrooms_id' => $track->id, 'is_main' => true],
            [
                'name' => 'الفرع الرئيسي - التجمع الخامس',
                'city' => 'القاهرة الجديدة',
                'address' => 'التسعين الشمالي، التجمع الخامس، القاهرة الجديدة',
                'phone' => '+20222223333',
                'whatsapp' => '+201011112222',
                'is_active' => true,
            ]
        );

        ShowroomBranch::firstOrCreate(
            ['showrooms_id' => $track->id, 'name' => 'فرع الشيخ زايد (صالة أركان)'],
            [
                'city' => 'الجيزة',
                'address' => 'الشيخ زايد، بجوار أركان بلازا، مدخل 2، صالة عرض 104',
                'phone' => '+201098765432',
                'whatsapp' => '+201098765432',
                'is_main' => false,
                'is_active' => true,
            ]
        );

        ShowroomBranch::firstOrCreate(
            ['showrooms_id' => $norhan->id, 'is_main' => true],
            [
                'name' => 'فرع المعادي الرئيسي',
                'city' => 'القاهرة',
                'address' => 'شارع 9، المعادي، القاهرة',
                'phone' => '+20233334444',
                'whatsapp' => '+201022223333',
                'is_active' => true,
            ]
        );

        ShowroomVerification::firstOrCreate(
            ['showrooms_id' => $track->id, 'status' => VerificationStatus::APPROVED],
            [
                'month' => 12,
                'monthly_price' => 500.00,
                'total_amount' => 6000.00,
                'start_at' => now()->subMonth(),
                'end_at' => now()->addMonths(11),
            ]
        );

        ShowroomContract::firstOrCreate(
            ['contract_number' => 'CNT-DEMO-TRK-2025'],
            [
                'showrooms_id' => $track->id,
                'started_at' => now()->subYear()->subDay()->toDateString(),
                'end_at' => now()->subDay()->toDateString(),
                'amount' => 12000.00,
                'max_rooms' => 15,
                'max_packages' => 5,
                'status' => ContractStatus::EXPIRED,
            ]
        );

        ShowroomContract::firstOrCreate(
            ['contract_number' => 'CNT-DEMO-TRK-2026'],
            [
                'showrooms_id' => $track->id,
                'started_at' => now()->toDateString(),
                'end_at' => now()->addYear()->toDateString(),
                'amount' => 18000.00,
                'max_rooms' => 30,
                'max_packages' => 10,
                'status' => ContractStatus::ACTIVE,
            ]
        );

        ShowroomContract::firstOrCreate(
            ['contract_number' => 'CNT-DEMO-NRH-2025'],
            [
                'showrooms_id' => $norhan->id,
                'started_at' => now()->subYear()->subDay()->toDateString(),
                'end_at' => now()->subDay()->toDateString(),
                'amount' => 10000.00,
                'max_rooms' => 10,
                'max_packages' => 4,
                'status' => ContractStatus::EXPIRED,
            ]
        );

        ShowroomContract::firstOrCreate(
            ['contract_number' => 'CNT-DEMO-NRH-2026'],
            [
                'showrooms_id' => $norhan->id,
                'started_at' => now()->toDateString(),
                'end_at' => now()->addYear()->toDateString(),
                'amount' => 14000.00,
                'max_rooms' => 20,
                'max_packages' => 8,
                'status' => ContractStatus::ACTIVE,
            ]
        );

        return [$track, $norhan, $vendorTrack];
    }

    /**
     * @return array<string, Room>
     */
    private function seedDemoRooms(Showroom $track, Showroom $norhan): array
    {
        $categoriesBySlug = Category::query()->pluck('id', 'slug');
        $activeTagIds = Tag::query()->where('is_active', true)->orderBy('id')->pluck('id')->all();

        $catalog = [
            'master' => [
                'sku' => 'BF-DEMO-MBR-01',
                'showrooms_id' => $track->id,
                'category_id' => $categoriesBySlug['master-bedrooms'] ?? Category::query()->value('id'),
                'name' => 'غرفة نوم ميلانو كونسيبت',
                'description' => 'سرير 180×200 + دولاب جرار 3 ضلف + تسريحة بمرآة LED ذكية + 2 كومود.',
                'price' => 100000.00,
                'discount_type' => DiscountType::FIXED,
                'discount_value' => 5000.00,
                'availability_status' => RoomAvailabilityStatus::AVAILABLE,
                'preparation_days' => 10,
                'warranty' => '10 سنوات ضمان إنشائي',
                'image' => 'rooms/demo-milano.jpg',
                'components' => [
                    ['name' => 'السرير الماستر', 'quantity' => 1, 'attr' => ['الأبعاد', '180 × 200', 'سم']],
                    ['name' => 'الدولاب الجرار الذكي', 'quantity' => 1, 'attr' => ['الأبعاد', '260 × 65 × 230', 'سم']],
                    ['name' => 'كومود جانبي', 'quantity' => 2, 'attr' => ['الخامة', 'خشب زان روماني 100%', null]],
                ],
                'tagIndexes' => [0, 1, 2, 3],
            ],
            'living' => [
                'sku' => 'BF-DEMO-LIV-02',
                'showrooms_id' => $track->id,
                'category_id' => $categoriesBySlug['living-rooms'] ?? Category::query()->value('id'),
                'name' => 'ليفينج لوفت مودرن (ركنة L)',
                'description' => 'ركنة حرف L مقاس 320×220 سم + طاولة قهوة رخام طبيعي.',
                'price' => 48000.00,
                'discount_type' => null,
                'discount_value' => null,
                'availability_status' => RoomAvailabilityStatus::AVAILABLE,
                'preparation_days' => 7,
                'warranty' => '5 سنوات ضمان شامل',
                'image' => 'rooms/demo-loft.jpg',
                'components' => [
                    ['name' => 'ركنة حرف L', 'quantity' => 1, 'attr' => ['المقاس', '320 × 220', 'سم']],
                    ['name' => 'طاولة قهوة', 'quantity' => 1, 'attr' => ['الخامة', 'قشرة جوز تركي طبيعي', null]],
                ],
                'tagIndexes' => [0, 2],
            ],
            'dining' => [
                'sku' => 'BF-DEMO-DIN-03',
                'showrooms_id' => $norhan->id,
                'category_id' => $categoriesBySlug['dining-rooms'] ?? Category::query()->value('id'),
                'name' => 'سفرة مودرن ماربل 8 كراسي',
                'description' => 'طاولة رخام مستورد 240 سم + 8 كراسي قماش مخملي + بوفيه ونيش.',
                'price' => 58000.00,
                'discount_type' => DiscountType::FIXED,
                'discount_value' => 10000.00,
                'availability_status' => RoomAvailabilityStatus::MADE_TO_ORDER,
                'preparation_days' => 14,
                'warranty' => '7 سنوات ضمان',
                'image' => 'rooms/demo-dining.jpg',
                'components' => [
                    ['name' => 'طاولة سفرة رخام', 'quantity' => 1, 'attr' => ['الطول', '240', 'سم']],
                    ['name' => 'كراسي سفرة مبطنة', 'quantity' => 8, 'attr' => ['التنجيد', 'كتان بلجيكي مقاوم للبقع', null]],
                ],
                'tagIndexes' => [1, 2, 3],
            ],
            'kids' => [
                'sku' => 'BF-DEMO-KID-04',
                'showrooms_id' => $track->id,
                'category_id' => $categoriesBySlug['kids-rooms'] ?? Category::query()->value('id'),
                'name' => 'غرفة أطفال نورديك سكاندى',
                'description' => '2 سرير 120 سم + مكتب دراسي مدمج + دولاب خشب زان نقي.',
                'price' => 72500.00,
                'discount_type' => null,
                'discount_value' => null,
                'availability_status' => RoomAvailabilityStatus::AVAILABLE,
                'preparation_days' => 10,
                'warranty' => '5 سنوات ضمان',
                'image' => 'rooms/demo-kids.jpg',
                'components' => [
                    ['name' => 'سرير أطفال', 'quantity' => 2, 'attr' => ['المقاس', '120 × 200', 'سم']],
                    ['name' => 'مكتب دراسة وملحقاته', 'quantity' => 1, 'attr' => ['الخامة', 'زان طبيعي مع دهان آمن', null]],
                ],
                'tagIndexes' => [0, 3],
            ],
            'salon' => [
                'sku' => 'BF-DEMO-SAL-05',
                'showrooms_id' => $norhan->id,
                'category_id' => $categoriesBySlug['salons-corners'] ?? Category::query()->value('id'),
                'name' => 'صالون استوديو إيليت نيو كلاسيك',
                'description' => 'كنبة 3 مقاعد + 2 فوتيه خشب زان أحمر مطعم بالنحاس + طاولة وسط.',
                'price' => 52500.00,
                'discount_type' => DiscountType::FIXED,
                'discount_value' => 10500.00,
                'availability_status' => RoomAvailabilityStatus::MADE_TO_ORDER,
                'preparation_days' => 21,
                'warranty' => '5 سنوات ضمان',
                'image' => 'rooms/demo-salon.jpg',
                'components' => [
                    ['name' => 'كنبة رئيسية 3 مقاعد', 'quantity' => 1, 'attr' => ['القماش', 'بوكليه مستورد', null]],
                    ['name' => 'فوتيه استقبال', 'quantity' => 2, 'attr' => ['الهيكل', 'زان أحمر مطعم بالنحاس', null]],
                ],
                'tagIndexes' => [1, 2],
            ],
        ];

        $seededRooms = [];

        foreach ($catalog as $key => $spec) {
            $room = Room::firstOrCreate(
                ['sku' => $spec['sku']],
                [
                    'showrooms_id' => $spec['showrooms_id'],
                    'category_id' => $spec['category_id'],
                    'name' => $spec['name'],
                    'description' => $spec['description'],
                    'price' => $spec['price'],
                    'discount_type' => $spec['discount_type'],
                    'discount_value' => $spec['discount_value'],
                    'availability_status' => $spec['availability_status'],
                    'preparation_days' => $spec['preparation_days'],
                    'warranty' => $spec['warranty'],
                    'status' => RoomStatus::PUBLISHED,
                    'current_step' => 4,
                    'published_at' => now(),
                ]
            );

            if (! $room->images()->exists()) {
                RoomImage::create([
                    'rooms_id' => $room->id,
                    'image_path' => $spec['image'],
                    'is_primary' => true,
                    'sort_order' => 1,
                ]);
            }

            if (! $room->components()->exists()) {
                foreach ($spec['components'] as $index => $compSpec) {
                    $comp = RoomComponent::create([
                        'rooms_id' => $room->id,
                        'name' => $compSpec['name'],
                        'quantity' => $compSpec['quantity'],
                        'sort_order' => $index + 1,
                    ]);

                    RoomComponentAttribute::create([
                        'room_component_id' => $comp->id,
                        'name' => $compSpec['attr'][0],
                        'value' => $compSpec['attr'][1],
                        'unit' => $compSpec['attr'][2],
                        'sort_order' => 1,
                    ]);
                }
            }

            $tagIds = collect($spec['tagIndexes'])
                ->map(static fn (int $idx): ?int => $activeTagIds[$idx] ?? null)
                ->filter()
                ->values()
                ->all();

            if (! empty($tagIds)) {
                $room->tags()->syncWithoutDetaching($tagIds);
            }

            $seededRooms[$key] = $room;
        }

        return $seededRooms;
    }

    /**
     * @param  array<string, Room>  $rooms
     * @return array<int, Package>
     */
    private function seedDemoPackages(Showroom $track, Showroom $norhan, array $rooms, User $vendorOwner): array
    {
        $pkg1 = Package::firstOrCreate(
            ['sku' => 'BF-DEMO-PKG-01'],
            [
                'showrooms_id' => $track->id,
                'name' => 'باقة الأناقة الهندسية المتكاملة 2025',
                'description' => 'باقة تجهيز شاملة بخامات زان طبيعي 100% وضمان معتمد مع توصيل وتركيب مجاني.',
                'image_path' => 'packages/demo-elegance.jpg',
                'price' => 185000.00,
                'status' => PackageStatus::PUBLISHED,
                'current_step' => 2,
                'published_at' => now(),
            ]
        );
        $pkg1->rooms()->sync([
            $rooms['master']->id => ['sort_order' => 1],
            $rooms['living']->id => ['sort_order' => 2],
            $rooms['kids']->id => ['sort_order' => 3],
        ]);

        $pkg2 = Package::firstOrCreate(
            ['sku' => 'BF-DEMO-PKG-02'],
            [
                'showrooms_id' => $norhan->id,
                'name' => 'باقة الاستقبال والسفرة العصرية',
                'description' => 'باقة متكاملة للاستقبال والسفرة تجمع بين الفخامة والسعر الاقتصادي.',
                'image_path' => 'packages/demo-reception.jpg',
                'price' => 92000.00,
                'status' => PackageStatus::PUBLISHED,
                'current_step' => 2,
                'published_at' => now()->subDay(),
            ]
        );
        $pkg2->rooms()->sync([
            $rooms['dining']->id => ['sort_order' => 1],
            $rooms['salon']->id => ['sort_order' => 2],
        ]);

        $bannerPromoType = PromotionType::query()->where('placement', 'banner')->first();
        if ($bannerPromoType) {
            Promotion::firstOrCreate(
                [
                    'showrooms_id' => $track->id,
                    'promotable_type' => 'package',
                    'promotable_id' => $pkg1->id,
                    'promotion_type_id' => $bannerPromoType->id,
                ],
                [
                    'days' => 30,
                    'daily_price' => $bannerPromoType->daily_price,
                    'total_amount' => round(30 * (float) $bannerPromoType->daily_price, 2),
                    'status' => PromotionStatus::ACTIVE,
                    'starts_at' => now()->subDay(),
                    'ends_at' => now()->addDays(29),
                    'created_by' => $vendorOwner->id,
                ]
            );
        }

        return [$pkg1, $pkg2];
    }

    /**
     * @param  array<string, Room>  $rooms
     */
    private function seedDemoClientProfiles(Showroom $track, Showroom $norhan, array $rooms): void
    {
        $demoClients = User::query()
            ->whereIn('email', ['client@example.com', 'ahmed.client@example.com'])
            ->get();

        $primaryClient = $demoClients->first();

        if ($primaryClient) {
            Review::firstOrCreate(
                ['user_id' => $primaryClient->id, 'reviewable_type' => 'room', 'reviewable_id' => $rooms['master']->id],
                [
                    'showrooms_id' => $track->id,
                    'rating' => 5,
                    'comment' => 'جودة خشب وتقفيل ممتازة جداً ومطابقة للمواصفات المعمارية.',
                    'status' => ReviewStatus::APPROVED,
                ]
            );

            Review::firstOrCreate(
                ['user_id' => $primaryClient->id, 'reviewable_type' => 'room', 'reviewable_id' => $rooms['dining']->id],
                [
                    'showrooms_id' => $norhan->id,
                    'rating' => 5,
                    'comment' => 'سفرة شيك جداً وخامة الرخام ممتازة.',
                    'status' => ReviewStatus::APPROVED,
                ]
            );

            $showroomReview = Review::firstOrCreate(
                ['user_id' => $primaryClient->id, 'reviewable_type' => 'showroom', 'reviewable_id' => $track->id],
                [
                    'showrooms_id' => $track->id,
                    'rating' => 5,
                    'comment' => 'تعامل احترافي والتزام بمواعيد التسليم.',
                    'status' => ReviewStatus::APPROVED,
                ]
            );

            ReviewReply::firstOrCreate(
                ['reviews_id' => $showroomReview->id],
                [
                    'user_id' => $track->user_id,
                    'reply' => 'شكراً لثقتكم، نسعد دائماً بخدمتكم وتوفير أعلى معايير الجودة المعمارية.',
                    'status' => ReviewStatus::APPROVED,
                ]
            );
        }

        $categoriesBySlug = Category::query()->pluck('id', 'slug');

        foreach ($demoClients as $client) {
            if (empty($client->name)) {
                $client->update(['name' => 'كريم عبد المجيد']);
            }

            $client->favoriteRooms()->syncWithoutDetaching([
                $rooms['master']->id,
                $rooms['dining']->id,
                $rooms['kids']->id,
            ]);

            if (! $client->homePlan()->exists()) {
                $plan = HomePlan::create([
                    'user_id' => $client->id,
                    'name' => 'بيتي الجديد',
                    'budget' => 300000.00,
                ]);

                // Snapshot price is 100,000 while current finalPrice is 95,000 -> showcases live priceAlert
                HomeSpace::create([
                    'home_plan_id' => $plan->id,
                    'category_id' => $categoriesBySlug['master-bedrooms'] ?? null,
                    'room_id' => $rooms['master']->id,
                    'name' => 'غرفة نوم ماستر',
                    'selected_price' => 100000.00,
                    'sort_order' => 1,
                ]);

                HomeSpace::create([
                    'home_plan_id' => $plan->id,
                    'category_id' => $categoriesBySlug['dining-rooms'] ?? null,
                    'room_id' => $rooms['dining']->id,
                    'name' => 'غرفة الطعام الرئيسية',
                    'selected_price' => $rooms['dining']->finalPrice(),
                    'sort_order' => 2,
                ]);

                HomeSpace::create([
                    'home_plan_id' => $plan->id,
                    'category_id' => $categoriesBySlug['salons-corners'] ?? null,
                    'room_id' => null,
                    'name' => 'صالون الاستقبال',
                    'selected_price' => null,
                    'sort_order' => 3,
                ]);
            }
        }
    }
}
