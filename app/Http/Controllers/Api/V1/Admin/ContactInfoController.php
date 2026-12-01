<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\UpdateContactInfoRequest;
use App\Http\Resources\V1\Admin\ContactInfoResource;
use App\Services\V1\Admin\AdminContactInfoService;
use Illuminate\Http\JsonResponse;

class ContactInfoController extends Controller
{
    public function __construct(
        private AdminContactInfoService $contactService
    ) {}

    /**
     * Display current contact info for admin settings & live preview.
     */
    public function show(): JsonResponse
    {
        $contact = $this->contactService->getContactInfo();

        return ApiResponse::success(new ContactInfoResource($contact));
    }

    /**
     * Update contact info upon clicking Save Changes.
     */
    public function update(UpdateContactInfoRequest $request): JsonResponse
    {
        $contact = $this->contactService->updateContactInfo($request->validated());

        return ApiResponse::success(
            new ContactInfoResource($contact),
            __('admin/cms.contact.messages.updated')
        );
    }
}
