<?php

namespace Tests\Feature;

use App\Enums\FaqStatus;
use App\Enums\UserScope;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFaqTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private FaqCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => UserScope::ADMIN,
        ]);

        $this->category = FaqCategory::factory()->create([
            'slug' => 'rooms-and-showrooms',
            'name' => [
                'ar' => 'الغرف والمعارض',
                'en' => 'Rooms & Showrooms',
            ],
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_list_faqs_with_pagination(): void
    {
        Faq::factory()->create([
            'faq_category_id' => $this->category->id,
            'sort_order' => 1,
            'question' => [
                'ar' => 'هل أقدر أشتري من BaytFolio مباشرة؟',
                'en' => 'Can I purchase directly through BaytFolio?',
            ],
            'answer' => [
                'ar' => 'منصة لاكتشاف ومقارنة الأثاث والتخطيط...',
                'en' => 'BaytFolio is a platform for discovering...',
            ],
            'status' => FaqStatus::ACTIVE,
        ]);

        $response = $this
            ->actingAs($this->admin, 'web')
            ->getJson(route('admin.cms.faqs.index'), ['Accept-Language' => 'ar']);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', null)
            ->assertJsonPath('data.items.0.order', '#01')
            ->assertJsonPath('data.items.0.question', 'هل أقدر أشتري من BaytFolio مباشرة؟')
            ->assertJsonPath('data.items.0.questionEn', 'Can I purchase directly through BaytFolio?')
            ->assertJsonPath('data.items.0.category', 'الغرف والمعارض')
            ->assertJsonPath('data.items.0.categoryKey', 'rooms-and-showrooms')
            ->assertJsonPath('data.items.0.status.value', 1)
            ->assertJsonPath('data.items.0.status.key', 'ACTIVE')
            ->assertJsonPath('data.items.0.status.label', 'نشط')
            ->assertJsonPath('data.items.0.status.badgeColor', 'success')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'items' => [
                        '*' => [
                            'id',
                            'order',
                            'question',
                            'questionEn',
                            'category',
                            'categoryKey',
                            'status' => ['value', 'key', 'label', 'badgeColor'],
                        ],
                    ],
                    'pagination' => ['currentPage', 'lastPage', 'perPage', 'total'],
                ],
            ]);
    }

    public function test_admin_can_filter_faqs_by_search_category_and_status(): void
    {
        $cat2 = FaqCategory::factory()->create([
            'slug' => 'favorites',
            'name' => ['ar' => 'المفضلة', 'en' => 'Favorites'],
        ]);

        Faq::factory()->create([
            'faq_category_id' => $this->category->id,
            'question' => ['ar' => 'سؤال فريد عن الأثاث', 'en' => 'Unique furniture question'],
            'status' => FaqStatus::ACTIVE,
        ]);

        Faq::factory()->create([
            'faq_category_id' => $cat2->id,
            'question' => ['ar' => 'سؤال آخر عن المفضلة', 'en' => 'Another question'],
            'status' => FaqStatus::INACTIVE,
        ]);

        // 1. Search filter
        $responseSearch = $this
            ->actingAs($this->admin, 'web')
            ->getJson(route('admin.cms.faqs.index', ['search' => 'فريد']));

        $responseSearch
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.question', 'سؤال فريد عن الأثاث');

        // 2. Category filter
        $responseCat = $this
            ->actingAs($this->admin, 'web')
            ->getJson(route('admin.cms.faqs.index', ['category' => 'favorites']));

        $responseCat
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.categoryKey', 'favorites');

        // 3. Status filter
        $responseInactive = $this
            ->actingAs($this->admin, 'web')
            ->getJson(route('admin.cms.faqs.index', ['status' => 0]), ['Accept-Language' => 'ar']);

        $responseInactive
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.status.value', 0)
            ->assertJsonPath('data.items.0.status.key', 'INACTIVE')
            ->assertJsonPath('data.items.0.status.label', 'معطل');
    }

    public function test_admin_can_list_faq_categories(): void
    {
        $response = $this
            ->actingAs($this->admin, 'web')
            ->getJson(route('admin.cms.faqs.categories'), ['Accept-Language' => 'ar']);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', null)
            ->assertJsonPath('data.0.slug', 'rooms-and-showrooms')
            ->assertJsonPath('data.0.name', 'الغرف والمعارض');
    }

    public function test_admin_can_view_single_faq_for_edit_modal(): void
    {
        $faq = Faq::factory()->create([
            'faq_category_id' => $this->category->id,
            'sort_order' => 1,
            'question' => [
                'ar' => 'هل أقدر أشتري من BaytFolio مباشرة؟',
                'en' => 'Can I purchase directly through BaytFolio?',
            ],
            'answer' => [
                'ar' => 'منصة لاكتشاف ومقارنة الأثاث والتخطيط...',
                'en' => 'BaytFolio is a platform...',
            ],
            'status' => FaqStatus::ACTIVE,
        ]);

        $response = $this
            ->actingAs($this->admin, 'web')
            ->getJson(route('admin.cms.faqs.show', $faq->id));

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', null)
            ->assertJsonPath('data.id', $faq->id)
            ->assertJsonPath('data.categoryId', $this->category->id)
            ->assertJsonPath('data.questionAr', 'هل أقدر أشتري من BaytFolio مباشرة؟')
            ->assertJsonPath('data.questionEn', 'Can I purchase directly through BaytFolio?')
            ->assertJsonPath('data.answerAr', 'منصة لاكتشاف ومقارنة الأثاث والتخطيط...')
            ->assertJsonPath('data.status.value', 1)
            ->assertJsonPath('data.status.key', 'ACTIVE')
            ->assertJsonPath('data.order', 1)
            ->assertJsonPath('data.orderCode', '#01');
    }

    public function test_admin_can_create_new_faq(): void
    {
        $payload = [
            'categoryId' => $this->category->id,
            'questionAr' => 'كيف أستخدم ميزة 3D Room Viewer؟',
            'questionEn' => 'How do I use 3D Room Viewer?',
            'answerAr' => 'تتيح لك الميزة استعراض الأثاث داخل الغرفة بتقنية الواقع الافتراضي.',
            'answerEn' => 'The feature allows you to view furniture in VR.',
            'status' => FaqStatus::ACTIVE->value,
            'sortOrder' => 8,
        ];

        $response = $this
            ->actingAs($this->admin, 'web')
            ->postJson(route('admin.cms.faqs.store'), $payload);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.questionAr', 'كيف أستخدم ميزة 3D Room Viewer؟')
            ->assertJsonPath('data.order', 8)
            ->assertJsonPath('data.status.value', 1);

        $this->assertDatabaseHas('faqs', [
            'faq_category_id' => $this->category->id,
            'sort_order' => 8,
            'status' => 1,
        ]);
    }

    public function test_admin_can_update_existing_faq(): void
    {
        $faq = Faq::factory()->create([
            'faq_category_id' => $this->category->id,
            'sort_order' => 1,
            'question' => ['ar' => 'سؤال قديم', 'en' => 'Old question'],
            'answer' => ['ar' => 'إجابة قديمة', 'en' => 'Old answer'],
            'status' => FaqStatus::ACTIVE,
        ]);

        $payload = [
            'questionAr' => 'سؤال محدث وجديد',
            'answerAr' => 'إجابة محدثة وجديدة',
            'status' => FaqStatus::INACTIVE->value,
            'sortOrder' => 5,
        ];

        $response = $this
            ->actingAs($this->admin, 'web')
            ->putJson(route('admin.cms.faqs.update', $faq->id), $payload);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.questionAr', 'سؤال محدث وجديد')
            ->assertJsonPath('data.order', 5)
            ->assertJsonPath('data.status.value', 0);

        $this->assertEquals('سؤال محدث وجديد', $faq->fresh()->question['ar']);
        $this->assertEquals(5, $faq->fresh()->sort_order);
        $this->assertEquals(FaqStatus::INACTIVE, $faq->fresh()->status);
    }

    public function test_admin_can_toggle_faq_status(): void
    {
        $faq = Faq::factory()->create([
            'faq_category_id' => $this->category->id,
            'status' => FaqStatus::ACTIVE,
        ]);

        // Toggle to inactive (0)
        $response = $this
            ->actingAs($this->admin, 'web')
            ->patchJson(route('admin.cms.faqs.update-status', $faq->id), [], ['Accept-Language' => 'ar']);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status.value', 0)
            ->assertJsonPath('data.status.key', 'INACTIVE')
            ->assertJsonPath('data.status.label', 'معطل');

        $this->assertEquals(FaqStatus::INACTIVE, $faq->fresh()->status);

        // Toggle back to active (1)
        $response2 = $this
            ->actingAs($this->admin, 'web')
            ->patchJson(route('admin.cms.faqs.update-status', $faq->id), ['status' => 1], ['Accept-Language' => 'ar']);

        $response2
            ->assertOk()
            ->assertJsonPath('data.status.value', 1)
            ->assertJsonPath('data.status.key', 'ACTIVE')
            ->assertJsonPath('data.status.label', 'نشط');

        $this->assertEquals(FaqStatus::ACTIVE, $faq->fresh()->status);
    }

    public function test_unauthenticated_user_cannot_access_cms_faqs(): void
    {
        $response = $this->getJson(route('admin.cms.faqs.index'));
        $response->assertUnauthorized();
    }

    public function test_validation_errors_when_creating_faq_with_missing_fields(): void
    {
        $response = $this
            ->actingAs($this->admin, 'web')
            ->postJson(route('admin.cms.faqs.store'), []);

        $response
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
