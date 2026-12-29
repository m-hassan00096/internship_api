<?php

namespace App\Http\Controllers\Api\V1\Vendor;

use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Vendor\ApplyVerificationRequest;
use App\Http\Requests\V1\Vendor\UpdateShowroomRequest;
use App\Http\Resources\V1\Vendor\ShowroomBranchResource;
use App\Http\Resources\V1\Vendor\ShowroomContractResource;
use App\Http\Resources\V1\Vendor\ShowroomResource;
use App\Http\Resources\V1\Vendor\ShowroomVerificationResource;
use App\Services\V1\Vendor\ShowroomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShowroomController extends Controller
{
    public function __construct(
        private ShowroomService $service
    ) {}

    /**
     * عرض الملف التعريفي لمعرض التاجر
     */
    public function show(Request $request): JsonResponse
    {
        $showroom = $this->service->getShowroom($request->user());

        return ApiResponse::success(
            new ShowroomResource($showroom)
        );
    }

    /**
     * تحديث بيانات وهوية المعرض
     */
    public function update(UpdateShowroomRequest $request): JsonResponse
    {
        $data = $request->validated();
        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo');
        }
        if ($request->hasFile('coverImage')) {
            $data['coverImage'] = $request->file('coverImage');
        }

        $showroom = $this->service->updateShowroom($request->user(), $data);

        return ApiResponse::success(
            new ShowroomResource($showroom),
            __('vendor/showroom.messages.updated_success')
        );
    }

    /**
     * عرض تفاصيل العقد والكوتا للمعرض
     */
    public function contract(Request $request): JsonResponse
    {
        $contract = $this->service->getContract($request->user());

        return ApiResponse::success(
            new ShowroomContractResource($contract)
        );
    }

    /**
     * عرض صفحة العقد والاستخدام الكاملة (العقد الحالي، نسب الاستهلاك، التوثيق، وسجل العقود)
     */
    public function contracts(Request $request): JsonResponse
    {
        $overview = $this->service->getContractAndUsageOverview($request->user());

        return ApiResponse::success([
            'activeContract' => $overview['activeContract']
                ? new ShowroomContractResource($overview['activeContract'])
                : null,
            'usage' => $overview['usage'],
            'verification' => [
                'isVerified' => $overview['verification']['isVerified'],
                'monthlyPrice' => $overview['verification']['monthlyPrice'],
                'current' => $overview['verification']['current']
                    ? new ShowroomVerificationResource($overview['verification']['current'])
                    : null,
            ],
            'history' => ShowroomContractResource::collection($overview['history']),
        ]);
    }

    /**
     * عرض حالة التوثيق الحالية وسجل التوثيق للمعرض
     */
    public function verification(Request $request): JsonResponse
    {
        $overview = $this->service->getVerificationOverview($request->user());

        return ApiResponse::success([
            'isVerified' => $overview['isVerified'],
            'monthlyPrice' => $overview['monthlyPrice'],
            'current' => $overview['current']
                ? new ShowroomVerificationResource($overview['current'])
                : null,
            'history' => ShowroomVerificationResource::collection($overview['history']),
            'totalPaidAmount' => $overview['totalPaidAmount'],
        ]);
    }

    /**
     * تقديم طلب توثيق جديد للمعرض
     */
    public function applyVerification(ApplyVerificationRequest $request): JsonResponse
    {
        $verification = $this->service->applyVerification(
            $request->user(),
            $request->integer('month')
        );

        return ApiResponse::success(
            new ShowroomVerificationResource($verification),
            __('vendor/showroom.messages.verification_submitted'),
            HttpStatusCode::CREATED
        );
    }

    /**
     * عرض فروع المعرض
     */
    public function branches(Request $request): JsonResponse
    {
        $branches = $this->service->listBranches($request->user());

        return ApiResponse::success(
            ShowroomBranchResource::collection($branches)
        );
    }
}
