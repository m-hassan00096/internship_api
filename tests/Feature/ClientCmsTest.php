<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\ContactInfo;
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
}
