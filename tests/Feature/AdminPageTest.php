<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Enums\UserScope;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => UserScope::ADMIN,
        ]);
    }

    public function test_admin_can_list_cms_pages(): void
    {
        Page::create([
            'slug' => 'terms-and-conditions',
            'title' => ['ar' => 'الشروط والأحكام', 'en' => 'Terms & Conditions'],
            'content' => [
                'documentCode' => 'TERMS-2025-V3',
                'lastUpdatedDate' => '2025-05-18',
                'sections' => [
                    'ar' => [
                        ['order' => 1, 'title' => '1. استخدام BaytFolio', 'content' => 'نص تجريبي'],
                    ],
                ],
            ],
            'status' => PageStatus::ACTIVE,
        ]);

        $response = $this
            ->actingAs($this->admin, 'web')
            ->getJson(route('admin.cms.pages.index'), ['Accept-Language' => 'ar']);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.slug', 'terms-and-conditions')
            ->assertJsonPath('data.0.title', 'الشروط والأحكام')
            ->assertJsonPath('data.0.documentCode', 'TERMS-2025-V3')
            ->assertJsonPath('data.0.sectionsCount', 1)
            ->assertJsonPath('data.0.status.value', 1)
            ->assertJsonPath('data.0.status.key', 'ACTIVE')
            ->assertJsonPath('data.0.status.label', 'منشورة ونشطة')
            ->assertJsonPath('data.0.status.badgeColor', 'success');
    }

    public function test_admin_can_view_single_cms_page_with_bilingual_sections(): void
    {
        $page = Page::create([
            'slug' => 'privacy-policy',
            'title' => ['ar' => 'سياسة الخصوصية', 'en' => 'Privacy Policy'],
            'content' => [
                'documentCode' => 'POL-PRV-2025-V4',
                'lastUpdatedDate' => '2025-05-18',
                'sections' => [
                    'ar' => [
                        ['order' => 1, 'title' => '1. مقدمة', 'content' => 'أهلاً بك في BaytFolio'],
                    ],
                    'en' => [
                        ['order' => 1, 'title' => '1. Introduction', 'content' => 'Welcome to BaytFolio'],
                    ],
                ],
            ],
            'status' => PageStatus::ACTIVE,
        ]);

        $response = $this
            ->actingAs($this->admin, 'web')
            ->getJson(route('admin.cms.pages.show', $page->slug), ['Accept-Language' => 'ar']);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.slug', 'privacy-policy')
            ->assertJsonPath('data.titleAr', 'سياسة الخصوصية')
            ->assertJsonPath('data.titleEn', 'Privacy Policy')
            ->assertJsonPath('data.documentCode', 'POL-PRV-2025-V4')
            ->assertJsonPath('data.status.value', 1)
            ->assertJsonPath('data.status.key', 'ACTIVE')
            ->assertJsonPath('data.status.label', 'منشورة ونشطة')
            ->assertJsonPath('data.sections.ar.0.title', '1. مقدمة')
            ->assertJsonPath('data.sections.en.0.title', '1. Introduction');
    }

    public function test_admin_can_update_cms_page_sections_and_metadata(): void
    {
        $page = Page::create([
            'slug' => 'terms-and-conditions',
            'title' => ['ar' => 'الشروط القديمة', 'en' => 'Old Terms'],
            'content' => [
                'documentCode' => 'OLD-V1',
                'lastUpdatedDate' => '2024-01-01',
                'sections' => [],
            ],
            'status' => PageStatus::ACTIVE,
        ]);

        $payload = [
            'titleAr' => 'الشروط والأحكام المحدثة',
            'documentCode' => 'TERMS-2025-V4',
            'lastUpdatedDate' => '2025-06-01',
            'status' => PageStatus::ACTIVE->value,
            'sections' => [
                'ar' => [
                    ['order' => 1, 'title' => '1. استخدام المنصة', 'content' => 'نص محدث'],
                ],
            ],
        ];

        $response = $this
            ->actingAs($this->admin, 'web')
            ->putJson(route('admin.cms.pages.update', $page->slug), $payload, ['Accept-Language' => 'ar']);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'تم حفظ التغييرات وتحديث محتوى الصفحة بنجاح.')
            ->assertJsonPath('data.titleAr', 'الشروط والأحكام المحدثة')
            ->assertJsonPath('data.documentCode', 'TERMS-2025-V4')
            ->assertJsonPath('data.lastUpdatedDate', '2025-06-01')
            ->assertJsonPath('data.status.value', 1);

        $this->assertEquals('TERMS-2025-V4', $page->fresh()->content['documentCode']);
    }

    public function test_admin_can_toggle_page_status(): void
    {
        $page = Page::create([
            'slug' => 'privacy-policy',
            'title' => ['ar' => 'سياسة الخصوصية', 'en' => 'Privacy Policy'],
            'content' => [],
            'status' => PageStatus::ACTIVE,
        ]);

        // Toggle to inactive (0)
        $response = $this
            ->actingAs($this->admin, 'web')
            ->patchJson(route('admin.cms.pages.update-status', $page->slug), [], ['Accept-Language' => 'ar']);

        $response->assertOk()
            ->assertJsonPath('data.status.value', 0)
            ->assertJsonPath('data.status.key', 'INACTIVE')
            ->assertJsonPath('data.status.label', 'معطلة');

        $this->assertEquals(PageStatus::INACTIVE, $page->fresh()->status);
    }

    public function test_unauthenticated_user_cannot_access_or_update_pages(): void
    {
        $response = $this->getJson(route('admin.cms.pages.index'));
        $response->assertUnauthorized();
    }
}
