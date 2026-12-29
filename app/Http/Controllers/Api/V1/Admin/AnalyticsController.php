<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Helpers\ApiResponse;
use App\Helpers\CsvResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\GetAnalyticsRequest;
use App\Services\V1\Admin\AdminAnalyticsService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public function __construct(
        private AdminAnalyticsService $analyticsService
    ) {}

    /**
     * Retrieve platform-wide analytics and performance reports.
     */
    public function index(GetAnalyticsRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->analyticsService->getAnalytics($request->validated())
        );
    }

    /**
     * Export showroom analytics report as UTF-8 CSV.
     */
    public function export(GetAnalyticsRequest $request): StreamedResponse
    {
        $rows = collect($this->analyticsService->getTopShowroomsReport(100))
            ->map(static fn (array $row): array => [
                $row['id'],
                $row['name'],
                $row['publishedRoomsCount'],
                $row['publishedPackagesCount'],
                $row['approvedReviewsCount'],
                $row['ratingAvg'],
            ]);

        return CsvResponse::download(
            'admin-analytics-'.now()->format('Y-m-d').'.csv',
            ['Showroom ID', 'Showroom Name', 'Published Rooms', 'Published Packages', 'Approved Reviews', 'Average Rating'],
            $rows
        );
    }
}
