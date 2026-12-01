<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\ListFaqRequest;
use App\Http\Requests\V1\Admin\StoreFaqRequest;
use App\Http\Requests\V1\Admin\UpdateFaqRequest;
use App\Http\Requests\V1\Admin\UpdateFaqStatusRequest;
use App\Http\Resources\V1\Admin\AdminFaqCategoryResource;
use App\Http\Resources\V1\Admin\AdminFaqDetailResource;
use App\Http\Resources\V1\Admin\AdminFaqResource;
use App\Services\V1\Admin\AdminFaqService;
use Illuminate\Http\JsonResponse;

class FaqController extends Controller
{
    public function __construct(
        private AdminFaqService $faqService
    ) {}

    /**
     * Screen 1: List all FAQs with search, category, and status filters.
     */
    public function index(ListFaqRequest $request): JsonResponse
    {
        $data = $this->faqService->getFaqs($request->validated());

        return ApiResponse::success($data);
    }

    /**
     * Categories dropdown options.
     */
    public function categories(): JsonResponse
    {
        $categories = $this->faqService->getCategories();

        return ApiResponse::success(AdminFaqCategoryResource::collection($categories));
    }

    /**
     * Modal view: Show FAQ details for editing.
     */
    public function show(int $id): JsonResponse
    {
        $faq = $this->faqService->getFaq($id);

        return ApiResponse::success(new AdminFaqDetailResource($faq));
    }

    /**
     * Modal submit: Create a new FAQ.
     */
    public function store(StoreFaqRequest $request): JsonResponse
    {
        $faq = $this->faqService->createFaq($request->validated());

        return ApiResponse::success(
            new AdminFaqDetailResource($faq),
            __('admin/cms.faq.messages.created'),
            HttpStatusCode::CREATED
        );
    }

    /**
     * Modal submit: Update an existing FAQ.
     */
    public function update(UpdateFaqRequest $request, int $id): JsonResponse
    {
        $faq = $this->faqService->updateFaq($id, $request->validated());

        return ApiResponse::success(
            new AdminFaqDetailResource($faq),
            __('admin/cms.faq.messages.updated')
        );
    }

    /**
     * Row action button: Toggle status between active and inactive.
     */
    public function updateStatus(UpdateFaqStatusRequest $request, int $id): JsonResponse
    {
        $newStatus = $request->has('status') ? $request->validated('status') : null;
        $faq = $this->faqService->toggleStatus($id, $newStatus);

        return ApiResponse::success(
            new AdminFaqResource($faq),
            __('admin/cms.faq.messages.status_updated')
        );
    }
}
