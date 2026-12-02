<?php

namespace App\Http\Controllers\Api\V1\Vendor;

use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Vendor\ListVendorTeamRequest;
use App\Http\Requests\V1\Vendor\StoreVendorTeamMemberRequest;
use App\Http\Requests\V1\Vendor\UpdateVendorTeamMemberRequest;
use App\Http\Resources\V1\Vendor\VendorTeamMemberResource;
use App\Services\V1\Vendor\VendorTeamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VendorTeamController extends Controller
{
    public function __construct(
        private VendorTeamService $teamService
    ) {}

    /**
     * عرض أعضاء فريق المعرض مع الكوتا والفلاتر
     */
    public function index(ListVendorTeamRequest $request): JsonResponse
    {
        $data = $this->teamService->getTeamList(
            $request->user(),
            $request->validated()
        );

        return ApiResponse::success($data);
    }

    /**
     * إضافة / دعوة عضو جديد إلى فريق المعرض
     */
    public function store(StoreVendorTeamMemberRequest $request): JsonResponse
    {
        $data = $request->validated();
        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar');
        }

        $member = $this->teamService->createMember($request->user(), $data);

        return ApiResponse::success(
            new VendorTeamMemberResource($member),
            __('vendor/team.messages.member_created'),
            HttpStatusCode::CREATED
        );
    }

    /**
     * تعديل بيانات أو دور أو حالة عضو فريق
     */
    public function update(UpdateVendorTeamMemberRequest $request, int $member): JsonResponse
    {
        $data = $request->validated();
        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar');
        }

        $teamMember = $this->teamService->updateMember($request->user(), $member, $data);

        return ApiResponse::success(
            new VendorTeamMemberResource($teamMember),
            __('vendor/team.messages.member_updated')
        );
    }

    /**
     * حذف عضو من فريق المعرض
     */
    public function destroy(Request $request, int $member): JsonResponse
    {
        $this->teamService->deleteMember($request->user(), $member);

        return ApiResponse::success(
            null,
            __('vendor/team.messages.member_deleted')
        );
    }
}
