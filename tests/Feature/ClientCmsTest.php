<?php

namespace Tests\Feature;

use App\Enums\FaqStatus;
use App\Enums\PageStatus;
use App\Models\ContactInfo;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_fetch_contact_info(): void
    {
        ContactInfo::instance();

        $this->getJson(route('client.contact-info'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.phone', '+20 2 3344 5566')
            ->assertJsonPath('data.whatsapp', '+20 10 9876 5432')
            ->assertJsonPath('data.email', 'support@baytfolio.com')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['phone', 'whatsapp', 'email', 'workingHours'],
            ]);
    }

    public function test_guest_can_fetch_active_page_localized_and_inactive_returns_not_found(): void
    {
        Page::factory()->create([
            'slug' => 'terms-and-conditions',
            'title' => ['ar' => 'الشروط والأحكام', 'en' => 'Terms & Conditions'],
            'content' => [
                'documentCode' => 'TERMS-2025-V3',
                'lastUpdatedDate' => '2025-05-18',
                'sections' => [
                    'ar' => [
                        ['order' => 2, 'title' => '2. الحسابات', 'content' => 'نص عربي ثاني'],
                        ['order' => 1, 'title' => '1. الاستخدام', 'content' => 'نص عربي أول'],
                    ],
                    'en' => [
                        ['order' => 1, 'title' => '1. Usage', 'content' => 'First English section'],
                    ],
                ],
            ],
            'status' => PageStatus::ACTIVE,
        ]);

        Page::factory()->create([
            'slug' => 'privacy-policy',
            'title' => ['ar' => 'سياسة الخصوصية', 'en' => 'Privacy Policy'],
            'status' => PageStatus::INACTIVE,
        ]);

        // Arabic response orders sections by 'order' ascending
        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.pages.show', 'terms-and-conditions'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.slug', 'terms-and-conditions')
            ->assertJsonPath('data.title', 'الشروط والأحكام')
            ->assertJsonPath('data.documentCode', 'TERMS-2025-V3')
            ->assertJsonPath('data.lastUpdatedDate', '2025-05-18')
            ->assertJsonCount(2, 'data.sections')
            ->assertJsonPath('data.sections.0.order', 1)
            ->assertJsonPath('data.sections.0.title', '1. الاستخدام')
            ->assertJsonPath('data.sections.1.order', 2);

        // English localization
        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('client.pages.show', 'terms-and-conditions'))
            ->assertOk()
            ->assertJsonPath('data.title', 'Terms & Conditions')
            ->assertJsonCount(1, 'data.sections')
            ->assertJsonPath('data.sections.0.title', '1. Usage');

        // Inactive or non-existent page returns 404
        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.pages.show', 'privacy-policy'))
            ->assertNotFound()
            ->assertJsonPath('success', false);

        $this->getJson(route('client.pages.show', 'non-existent-slug'))
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_guest_can_list_localized_faqs_and_filter_by_category_or_search(): void
    {
        $myHomeCategory = FaqCategory::factory()->create([
            'name' => ['ar' => 'My Home', 'en' => 'My Home'],
            'slug' => 'my-home',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $packagesCategory = FaqCategory::factory()->create([
            'name' => ['ar' => 'باقات التجهيز', 'en' => 'Packages'],
            'slug' => 'packages',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $inactiveCategory = FaqCategory::factory()->create([
            'name' => ['ar' => 'قسم معطل', 'en' => 'Inactive'],
            'slug' => 'inactive',
            'is_active' => false,
        ]);

        $faqBudget = Faq::factory()->create([
            'faq_category_id' => $myHomeCategory->id,
            'question' => ['ar' => 'هل أقدر أحدد ميزانية في My Home؟', 'en' => 'Can I set a budget in My Home?'],
            'answer' => ['ar' => 'نعم يمكنك تحديد الميزانية التقديرية.', 'en' => 'Yes, you can set an estimated budget.'],
            'sort_order' => 1,
            'status' => FaqStatus::ACTIVE,
        ]);

        $faqPackage = Faq::factory()->create([
            'faq_category_id' => $packagesCategory->id,
            'question' => ['ar' => 'إزاي أستخدم باقات التجهيز؟', 'en' => 'How do I use furnishing packages?'],
            'answer' => ['ar' => 'يمكنك تصفح الباقات والمقارنة بينها.', 'en' => 'You can browse and compare packages.'],
            'sort_order' => 2,
            'status' => FaqStatus::ACTIVE,
        ]);

        // Inactive FAQ or FAQ under inactive category must be excluded
        Faq::factory()->create([
            'faq_category_id' => $myHomeCategory->id,
            'status' => FaqStatus::INACTIVE,
        ]);
        Faq::factory()->create([
            'faq_category_id' => $inactiveCategory->id,
            'status' => FaqStatus::ACTIVE,
        ]);

        // Arabic list returns all 2 active FAQs ordered cleanly + categories with counts
        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('client.faqs.index'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.totalCount', 2)
            ->assertJsonPath('data.filteredCount', 2)
            ->assertJsonCount(2, 'data.categories')
            ->assertJsonPath('data.categories.0.slug', 'my-home')
            ->assertJsonPath('data.categories.0.faqsCount', 1)
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.id', $faqBudget->id)
            ->assertJsonPath('data.items.0.orderCode', '#01')
            ->assertJsonPath('data.items.0.question', 'هل أقدر أحدد ميزانية في My Home؟')
            ->assertJsonPath('data.items.1.id', $faqPackage->id)
            ->assertJsonPath('data.items.1.orderCode', '#02');

        // English localization + categorySlug filter
        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('client.faqs.index', ['categorySlug' => 'packages']))
            ->assertOk()
            ->assertJsonPath('data.totalCount', 2)
            ->assertJsonPath('data.filteredCount', 1)
            ->assertJsonPath('data.items.0.id', $faqPackage->id)
            ->assertJsonPath('data.items.0.question', 'How do I use furnishing packages?')
            ->assertJsonPath('data.items.0.category.name', 'Packages');

        // Search + categoryId filter
        $this->getJson(route('client.faqs.index', [
            'categoryId' => $myHomeCategory->id,
            'search' => 'الميزانية',
        ]))
            ->assertOk()
            ->assertJsonPath('data.filteredCount', 1)
            ->assertJsonPath('data.items.0.id', $faqBudget->id);
    }
}
