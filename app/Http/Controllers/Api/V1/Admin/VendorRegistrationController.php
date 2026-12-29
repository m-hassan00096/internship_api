<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\ApproveRegistrationRequest;
use App\Http\Requests\V1\Admin\ListVendorRegistrationsRequest;
use App\Http\Requests\V1\Admin\RejectRegistrationRequest;
use App\Http\Requests\V1\Admin\SetupVendorRegistrationRequest;
use App\Http\Requests\V1\Admin\UpdateRegistrationStatusRequest;
use App\Http\Requests\V1\Admin\ViewVendorRegistrationRequest;
use App\Http\Resources\V1\Admin\VendorRegistrationDetailResource;
use App\Http\Resources\V1\Admin\VendorRegistrationListResource;
use App\Services\V1\Admin\AdminShowroomService;
use App\Services\V1\Admin\VendorRegistrationService;
use Illuminate\Http\JsonResponse;

class VendorRegistrationController extends Controller
{
    public function __construct(
        private VendorRegistrationService $service,
        private AdminShowroomService $showroomService
    ) {}

    public function index(ListVendorRegistrationsRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $status = $request->filled('status') ? $request->integer('status') : null;
        $search = $request->filled('search') ? $request->string('search')->toString() : null;
        $perPage = $request->filled('perPage') ? $request->integer('perPage') : 15;

        $registrations = $this->service->getRegistrations($status, $search, $perPage, $validated);
        $meta = $this->service->getSummaryAndFilters();

        return ApiResponse::success([
            'kpis' => $meta['kpis'],
            'filters' => $meta['filters'],
            'items' => VendorRegistrationListResource::collection($registrations->getCollection()),
            'pagination' => [
                'currentPage' => $registrations->currentPage(),
                'lastPage' => $registrations->lastPage(),
                'perPage' => $registrations->perPage(),
                'total' => $registrations->total(),
            ],
        ]);
    }

    public function show(ViewVendorRegistrationRequest $request, int|string $id): JsonResponse
    {
        $registration = $this->service->getDetails($id);

        return ApiResponse::success(
            new VendorRegistrationDetailResource($registration)
        );
    }

    public function changeStatus(UpdateRegistrationStatusRequest $request, int|string $id): JsonResponse
    {
        $this->service->changeStatus(
            id: $id,
            status: $request->integer('status'),
            notes: $request->input('notes'),
            adminUser: $request->user()
        );

        return ApiResponse::success(
            null,
            __('vendor/registration.admin.status_updated')
        );
    }

    public function approve(ApproveRegistrationRequest $request, int|string $id): JsonResponse
    {
        $this->service->approveAndGenerateSetupLink(
            id: $id,
            adminUser: $request->user(),
            notes: $request->input('notes')
        );

        return ApiResponse::success(
            null,
            __('vendor/registration.admin.approved_success')
        );
    }

    public function reject(RejectRegistrationRequest $request, int|string $id): JsonResponse
    {
        $this->service->rejectRegistration(
            id: $id,
            reason: $request->string('reason')->toString(),
            adminUser: $request->user()
        );

        return ApiResponse::success(
            null,
            __('vendor/registration.admin.rejected_success')
        );
    }

    /**
     * Complete full showroom onboarding setup (account, showroom, branch, contract, and optional verification).
     */
    public function setup(SetupVendorRegistrationRequest $request, int|string $id): JsonResponse
    {
        $registration = $this->service->setupShowroom(
            id: $id,
            data: $request->validated(),
            logo: $request->file('logo'),
            coverImage: $request->file('coverImage'),
            contractFile: $request->file('contract.contractFile'),
            adminUser: $request->user(),
            showroomService: $this->showroomService
        );

        return ApiResponse::success(
            new VendorRegistrationDetailResource($registration),
            __('vendor/registration.admin.setup_success'),
            HttpStatusCode::CREATED
        );
    }
}
