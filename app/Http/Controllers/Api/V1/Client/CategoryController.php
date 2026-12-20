<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\V1\Client\ClientCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(
        private ClientCategoryService $categoryService
    ) {}

    /**
     * Public room categories taxonomy index for the Explore by Space page.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $search = trim((string) ($request->query('search') ?? $request->query('keyword') ?? ''));

        return ApiResponse::success(
            $this->categoryService->getTaxonomyIndex($search !== '' ? $search : null)
        );
    }
}
