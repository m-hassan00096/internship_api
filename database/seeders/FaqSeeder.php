<?php

namespace Database\Seeders;

use App\Enums\FaqStatus;
use App\Models\Faq;
use App\Models\FaqCategory;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Categories matching Figma
        $categoriesData = [
            [
                'slug' => 'rooms-and-showrooms',
                'name' => [
                    'ar' => 'الغرف والمعارض',
                    'en' => 'Rooms & Showrooms',
                ],
                'sort_order' => 1,
            ],
            [
                'slug' => 'favorites',
                'name' => [
                    'ar' => 'المفضلة',
                    'en' => 'Favorites',
                ],
                'sort_order' => 2,
            ],
            [
                'slug' => 'my-home',
                'name' => [
                    'ar' => 'My Home',
                    'en' => 'My Home',
                ],
                'sort_order' => 3,
            ],
            [
                'slug' => 'comparison',
                'name' => [
                    'ar' => 'المقارنة',
                    'en' => 'Comparison',
                ],
                'sort_order' => 4,
            ],
            [
                'slug' => 'packages',
                'name' => [
                    'ar' => 'الباقات',
                    'en' => 'Packages',
                ],
                'sort_order' => 5,
            ],
            [
                'slug' => 'reviews',
                'name' => [
                    'ar' => 'التقييمات',
                    'en' => 'Reviews',
                ],
                'sort_order' => 6,
            ],
            [
                'slug' => 'account',
                'name' => [
                    'ar' => 'الحساب',
                    'en' => 'Account',
                ],
                'sort_order' => 7,
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = FaqCategory::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'sort_order' => $cat['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        // 2. Seed FAQs exactly matching Figma table #01 to #07
        $faqsData = [
            [
                'sort_order' => 1,
                'category_slug' => 'rooms-and-showrooms',
                'question' => [
                    'ar' => 'هل أقدر أشتري من BaytFolio مباشرة؟',
                    'en' => 'Can I purchase directly through BaytFolio?',
                ],
                'answer' => [
                    'ar' => 'منصة لاكتشاف ومقارنة الأثاث والتخطيط، ويتم التواصل والشراء مباشرة مع المعرض أو المصنع المعتمد في BaytFolio.',
                    'en' => 'BaytFolio is a platform for discovering, comparing, and planning furniture. Communication and purchasing are done directly with authorized showrooms or manufacturers.',
                ],
            ],
            [
                'sort_order' => 2,
                'category_slug' => 'favorites',
                'question' => [
                    'ar' => 'كيف أضيف غرفة إلى المفضلة؟',
                    'en' => 'How do I add a room to my favorites?',
                ],
                'answer' => [
                    'ar' => 'يمكنك الضغط على أيقونة القلب الموجودة على بطاقة أي غرفة لحفظها في قائمتك المفضلة والرجوع إليها لاحقاً.',
                    'en' => 'Click the heart icon on any room card to save it to your favorites list for future reference.',
                ],
            ],
            [
                'sort_order' => 3,
                'category_slug' => 'my-home',
                'question' => [
                    'ar' => 'كيف أستخدم ميزة My Home لتنسيق منزلي؟',
                    'en' => 'How do I use My Home to furnish and organize my space?',
                ],
                'answer' => [
                    'ar' => 'تتيح لك ميزة My Home توزيع وتنسيق الغرف والأثاث ومطابقة الأبعاد واقعياً لتأثيث منزلك بسهولة وبدقة عالية.',
                    'en' => 'My Home allows you to organize and coordinate rooms and furniture with realistic spatial matching and layout planning.',
                ],
            ],
            [
                'sort_order' => 4,
                'category_slug' => 'comparison',
                'question' => [
                    'ar' => 'كيف أقوم بمقارنة الغرف والمنتجات جنباً إلى جنب؟',
                    'en' => 'How can I compare rooms and products side-by-side?',
                ],
                'answer' => [
                    'ar' => 'اختر خيار المقارنة على الغرف المرغوبة لمقارنة المواصفات والخامات والأسعار والأبعاد في جدول موحد وسهل القراءة.',
                    'en' => 'Select the compare option on desired rooms to view specifications, materials, prices, and dimensions side-by-side.',
                ],
            ],
            [
                'sort_order' => 5,
                'category_slug' => 'packages',
                'question' => [
                    'ar' => 'ما هي باقات التأثيث وما الفرق بينها وبين الغرف الفردية؟',
                    'en' => 'What are furnishing packages and how do they differ from rooms?',
                ],
                'answer' => [
                    'ar' => 'باقات التأثيث هي حلول متكاملة تشمل عدة غرف متناسقة بأسعار تفضيلية مقارنة بشراء كل غرفة بشكل منفصل.',
                    'en' => 'Furnishing packages are turnkey multi-room solutions at preferential package pricing compared to individual room purchases.',
                ],
            ],
            [
                'sort_order' => 6,
                'category_slug' => 'reviews',
                'question' => [
                    'ar' => 'كيف يتم تقييم المنتجات والمعارض في المنصة؟',
                    'en' => 'How are products and showrooms rated on the platform?',
                ],
                'answer' => [
                    'ar' => 'يتم التقييم من قبل العملاء الفعليين بعد التحقق من الطلبات وفق معايير الجودة والالتزام ودقة المواعيد ومطابقة المواصفات.',
                    'en' => 'Ratings are submitted by verified customers evaluating quality, adherence, and timely delivery.',
                ],
            ],
            [
                'sort_order' => 7,
                'category_slug' => 'account',
                'question' => [
                    'ar' => 'كيف يمكنني تعديل بيانات حسابي الشخصي أو كلمة المرور؟',
                    'en' => 'How do I update my profile details or password?',
                ],
                'answer' => [
                    'ar' => 'من خلال الدخول إلى إعدادات الحساب في القائمة العلوية ثم تعديل البيانات الشخصية أو تغيير كلمة المرور وحفظ التغييرات.',
                    'en' => 'Navigate to account settings from the top menu to update your personal profile details or change your password.',
                ],
            ],
        ];

        foreach ($faqsData as $data) {
            $cat = $categories[$data['category_slug']] ?? null;
            if (! $cat) {
                continue;
            }

            Faq::updateOrCreate(
                [
                    'sort_order' => $data['sort_order'],
                ],
                [
                    'faq_category_id' => $cat->id,
                    'question' => $data['question'],
                    'answer' => $data['answer'],
                    'status' => FaqStatus::ACTIVE,
                ]
            );
        }
    }
}
