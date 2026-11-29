<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\UpdatePageRequest;
use App\Http\Resources\V1\Admin\AdminPageDetailResource;
use App\Http\Resources\V1\Admin\AdminPageResource;
use App\Services\V1\Admin\AdminPageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function __construct(
        private AdminPageService $pageService
    ) {}

    /**
     * List all CMS policy pages (Terms & Conditions, Privacy Policy, etc.).
     */
    public function index(): JsonResponse
    {
        $pages = $this->pageService->getPages();

        return ApiResponse::success(AdminPageResource::collection($pages));
    }

    /**
     * Show single page details with bilingual sections for editing.
     */
    public function show(string $slug): JsonResponse
    {
        $page = $this->pageService->getPage($slug);

        return ApiResponse::success(new AdminPageDetailResource($page));
    }

    /**
     * Update page title, document code, date, and sections.
     */
    public function update(UpdatePageRequest $request, string $slug): JsonResponse
    {
        $page = $this->pageService->updatePage($slug, $request->validated());

        return ApiResponse::success(
            new AdminPageDetailResource($page),
            __('admin/cms.pages.messages.updated')
        );
    }

    /**
     * Toggle or update page published/active status.
     */
    public function updateStatus(Request $request, string $slug): JsonResponse
    {
        $newStatus = $request->input('status', $request->input('isActive', $request->input('is_active')));

        $page = $this->pageService->toggleStatus($slug, $newStatus);

        return ApiResponse::success(
            new AdminPageResource($page),
            __('admin/cms.pages.messages.status_updated')
        );
    }
}
