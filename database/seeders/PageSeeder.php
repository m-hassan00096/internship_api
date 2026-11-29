<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Terms and Conditions
        Page::updateOrCreate(
            ['slug' => 'terms-and-conditions'],
            [
                'title' => [
                    'ar' => 'الشروط والأحكام',
                    'en' => 'Terms & Conditions',
                ],
                'content' => [
                    'documentCode' => 'TERMS-2025-V3',
                    'lastUpdatedDate' => '2025-05-18',
                    'sections' => [
                        'ar' => [
                            [
                                'order' => 1,
                                'title' => '1. استخدام BaytFolio',
                                'content' => 'تعد منصة وتطبيق BaytFolio منصة رقمية متخصصة في استكشاف وتنسيق وتخطيط أثاث المنازل وتجهيزات الغرف، ومقارنة تصاميم ومعروضات المعارض والمصانع الشريكة في المنصة. استخدامك للمنصة إقراراً صريحاً بموافقتك على كافة الشروط والضوابط الواردة هنا دون قيد أو شرط.',
                            ],
                            [
                                'order' => 2,
                                'title' => '2. الحسابات والمحتوى الشخصي',
                                'content' => 'يلتزم المستخدم بتقديم بيانات صحيحة ودقيقة عند إنشاء حسابه في BaytFolio، ويتحمل كامل المسؤولية عن سرية بيانات تسجيل الدخول، وحفظ المستندات بدقة في إدارة غرفه ومشاريعه في ميزة My Home، وحذف حسابه في أي وقت من خلال إعدادات التطبيق.',
                            ],
                            [
                                'order' => 3,
                                'title' => '3. الغرف والأسعار ومعايير المعارض',
                                'content' => 'منصة BaytFolio هي منصة استعراض وتخطيط ومقارنة وتواصل فقط، كافة صور الغرف والمنتجات وتفاصيل الخامات والأسعار المعروضة يتم توفيرها ونشرها مباشرة من قبل المعارض المعتمدة في المنصة، دون أدنى مسؤولية عن البيع المباشر أو الالتزام بالتسعير في فروع المعارض الواقعية.',
                            ],
                            [
                                'order' => 4,
                                'title' => '4. التواصل والشراء',
                                'content' => 'تعتبر المعاينة عبر اتفاقية تجنيب BaytFolio وتحث مستوفية التحصيل والتقدير في الإجراء المالي. يتم الاتفاق النهائي والتعاقد وتحديد أسعار الشراء وإجراءات الدفع والتسليم والاستلام والضمان بشكل مباشر وحصري بين العميل والمعرض أو المصنع المعني دون أدنى مسؤولية على المنصة عن أي خدمات دفع الكتروني لقيمة الأثاث، أو إتمام عمليات البيع والشراء عبر الإنترنت، أو خدمات الشحن اللوجستي أو استبدال الطلبات.',
                            ],
                            [
                                'order' => 5,
                                'title' => '5. التقييمات والاستخدام المقبول',
                                'content' => 'يحق للمستخدمين الذين تفاعلوا مع المعارض تقديم تقييمات موضوعية وصادقة تعكس تجربتهم الحقيقية. تحظر تماماً أي محتوى مسيء، أو تقييمات مضللة وكاذبة، أو انتهاك للقوانين السارية أو حقوق الملكية الفكرية. تحتفظ إدارة BaytFolio بحق إخفاء أو إزالة أي محتوى مخالف دون إشعار مسبق.',
                            ],
                            [
                                'order' => 6,
                                'title' => '6. تحديث الشروط والتواصل',
                                'content' => 'يحق لإدارة BaytFolio تحديث هذه الشروط والأحكام كلما دعت الحاجة التشغيلية أو القانونية، ويصبح أي تعديل نافذاً فور نشره على المنصة وتحديث تاريخ السريان أدناه. لأي استفسار يتعلق بالشروط والأحكام، يرجى التواصل معنا عبر البريد الإلكتروني المعتمد support@baytfolio.com أو من خلال صفحة تواصل معنا في المنصة.',
                            ],
                        ],
                        'en' => [
                            [
                                'order' => 1,
                                'title' => '1. Use of BaytFolio',
                                'content' => 'BaytFolio is a specialized digital platform for discovering, coordinating, and planning home furniture and room setups, comparing designs from partner showrooms and factories.',
                            ],
                            [
                                'order' => 2,
                                'title' => '2. Accounts & Personal Content',
                                'content' => 'Users agree to provide accurate information when registering on BaytFolio, and maintain the confidentiality of their credentials and My Home projects.',
                            ],
                            [
                                'order' => 3,
                                'title' => '3. Rooms, Pricing & Showroom Standards',
                                'content' => 'BaytFolio is a discovery and comparison platform only. All room photos, materials, and pricing are published directly by authorized showrooms.',
                            ],
                            [
                                'order' => 4,
                                'title' => '4. Communication & Purchases',
                                'content' => 'Purchasing, contract agreements, payments, and delivery are arranged directly between the customer and the respective showroom or manufacturer.',
                            ],
                            [
                                'order' => 5,
                                'title' => '5. Reviews & Acceptable Use',
                                'content' => 'Users who have interacted with showrooms may post genuine reviews. Inappropriate, fraudulent, or infringing content is strictly prohibited.',
                            ],
                            [
                                'order' => 6,
                                'title' => '6. Terms Updates & Contact',
                                'content' => 'BaytFolio reserves the right to update these terms as needed. For inquiries, contact us at support@baytfolio.com or via Contact Us.',
                            ],
                        ],
                    ],
                ],
                'status' => PageStatus::INACTIVE,
            ]
        );

        // 2. Seed Privacy Policy
        Page::updateOrCreate(
            ['slug' => 'privacy-policy'],
            [
                'title' => [
                    'ar' => 'سياسة الخصوصية',
                    'en' => 'Privacy Policy',
                ],
                'content' => [
                    'documentCode' => 'POL-PRV-2025-V4',
                    'lastUpdatedDate' => '2025-05-18',
                    'sections' => [
                        'ar' => [
                            [
                                'order' => 1,
                                'title' => '1. مقدمة',
                                'content' => 'أهلاً بك في منصة BaytFolio. تلتزم المنصة باحترام خصوصيتك وحماية بياناتك الشخصية عند استخدامك لموقعنا الإلكتروني وتطبيقاتنا وخدمات استعراض غرف وتأثيث تجهيزات المعارض والمصانع الشريكة. توضح هذه السياسة طبيعة البيانات المجمعة وكيفية إدارتها وفق أعلى المعايير المهنية.',
                            ],
                            [
                                'order' => 2,
                                'title' => '2. البيانات التي نجمعها',
                                'content' => 'نقوم بجمع البيانات الضرورية لتقديم الخدمة وتجربة استعراض مخصصة: بيانات الحساب والملف الشخصي (مثل الاسم، رقم الهاتف، البريد الإلكتروني، وكلمة المرور عند التسجيل)، بيانات التفضيلات والغرف: الغرف والمجموعات المحفوظة في المفضلة، حسابات مشروع My Home والمقارنات، بيانات التواصل والاستفسار: الرسائل وطلبات الاستفسار المرسلة إلى المعارض والمصانع الشريكة عبر المنصة، البيانات التقنية ومحددات الاستخدام: عنوان IP، نوع الجهاز والمتصفح، وبيانات التفاعل مع الواجهة لتحسين الأداء.',
                            ],
                            [
                                'order' => 3,
                                'title' => '3. كيف نستخدم بياناتك',
                                'content' => 'نستخدم البيانات المجمعة للأغراض التشغيلية التالية حصراً: تمكينك من إدارة وتنسيق مشروع تجهيز المنزل (My Home) وحفظ تفضيلات التصميم، تسهيل إيصال طلباتك واستفساراتك إلى المعارض الشريكة المعنية بالغرف والباقات التي تحددها، إرسال التحديثات الهامة وخدماتك وتنبيهات الأمان أو التغييرات في السياسات والخدمات، تحليل وتحسين كفاءة المنصة وسرعة تصفحها وتقديم تجربة تصفح متوافقة وخالية من الأعطال.',
                            ],
                            [
                                'order' => 4,
                                'title' => '4. حماية بياناتك وحقوقك',
                                'content' => 'نطبق تدابير أمنية وفنية متزنة لتشفير البيانات وحمايتها من الوصول غير المصرح به أو التعديل أو الإفصاح. يحق لك في أي وقت: الوصول إلى بياناتك المسجلة وطلب مراجعتها أو تصحيحها من خلال إعدادات حسابك، طلب حذف حسابك وبياناتك الشخصية المرتبطة به وفق الضوابط التشغيلية والقانونية، التحكم في تفضيلات الإشعارات والتواصل التسويقي. نؤكد أن BaytFolio لا تقوم ببيع أو تأجير بياناتك الشخصية لأي أطراف ثالثة لأغراض تجارية مستقلة.',
                            ],
                            [
                                'order' => 5,
                                'title' => '5. تواصل معنا',
                                'content' => 'إذا كان لديك أي استفسار أو رغبة في ممارسة حقوقك المتعلقة ببياناتك الشخصية وسياسة الخصوصية، يمكنك التواصل مع فريق حماية البيانات عبر: البريد الإلكتروني المعتمد: privacy@baytfolio.com / support@baytfolio.com، رقم الهاتف الموحد: +20 2 3344 5566، أو من خلال زيارة قسم تواصل معنا في موقع وتطبيق المنصة.',
                            ],
                        ],
                        'en' => [
                            [
                                'order' => 1,
                                'title' => '1. Introduction',
                                'content' => 'Welcome to BaytFolio. We are committed to protecting your privacy and personal data when using our website, applications, and showroom browsing services.',
                            ],
                            [
                                'order' => 2,
                                'title' => '2. Data We Collect',
                                'content' => 'We collect information necessary to deliver personalized services: account details, favorites, My Home layout preferences, inquiry messages, and technical device data.',
                            ],
                            [
                                'order' => 3,
                                'title' => '3. How We Use Your Data',
                                'content' => 'Collected data is used to manage your My Home layouts, forward inquiries to selected showrooms, deliver system notifications, and optimize platform speed.',
                            ],
                            [
                                'order' => 4,
                                'title' => '4. Data Protection & Your Rights',
                                'content' => 'We employ balanced technical encryption standards. You retain full rights to access, amend, or delete your account at any time. We never sell your personal data.',
                            ],
                            [
                                'order' => 5,
                                'title' => '5. Contact Us',
                                'content' => 'For inquiries regarding your privacy rights, reach out to our team at privacy@baytfolio.com or call +20 2 3344 5566.',
                            ],
                        ],
                    ],
                ],
                'status' => PageStatus::ACTIVE,
            ]
        );
    }
}
