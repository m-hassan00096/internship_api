<?php

namespace App\Http\Resources\V1\Admin;

use App\Enums\ContractStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ShowroomStatus;
use App\Enums\UserActive;
use App\Enums\VerificationStatus;
use App\Helpers\MediaUrl;
use App\Models\VendorRegistration;
use App\Models\VendorRegistrationHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin VendorRegistration
 */
class VendorRegistrationDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof RegistrationStatus
            ? $this->status
            : RegistrationStatus::tryFrom((int) $this->status);

        $latestHistory = $this->relationLoaded('histories')
            ? $this->histories->first()
            : null;

        $rejectedHistory = ($status === RegistrationStatus::REJECTED && $this->relationLoaded('histories'))
            ? $this->histories->first(fn (VendorRegistrationHistory $history): bool => $history->status === RegistrationStatus::REJECTED)
            : null;

        $reviewer = ($latestHistory && $latestHistory->relationLoaded('changedBy'))
            ? $latestHistory->changedBy
            : null;

        return [
            'id' => $this->id,
            'registrationNumber' => $this->registration_number,
            'vendorName' => $this->vendor_name,
            'businessType' => $this->whenLoaded('businessType', function (): ?array {
                if (! $this->businessType) {
                    return null;
                }

                return [
                    'id' => $this->businessType->id,
                    'name' => $this->businessType->localizedName(),
                ];
            }),
            'contactName' => $this->contact_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'hasWhatsapp' => (bool) $this->has_whatsapp,
            'status' => [
                'value' => $status?->value,
                'name' => $status?->name,
                'label' => $status?->label(),
                'message' => $status?->message(),
            ],
            'rejectionReason' => $rejectedHistory?->notes,
            'latestNotes' => $latestHistory?->notes,
            'reviewer' => $reviewer ? [
                'id' => $reviewer->id,
                'email' => $reviewer->email,
            ] : null,
            'vendorAccount' => $this->whenLoaded('user', function (): ?array {
                if (! $this->user) {
                    return null;
                }

                $userActive = $this->user->user_active instanceof UserActive
                    ? $this->user->user_active
                    : UserActive::tryFrom((int) $this->user->user_active);

                return [
                    'id' => $this->user->id,
                    'email' => $this->user->email,
                    'userActive' => [
                        'value' => $userActive?->value,
                        'name' => $userActive?->name,
                        'label' => $userActive?->label(),
                    ],
                ];
            }),
            'timeline' => VendorRegistrationHistoryResource::collection($this->whenLoaded('histories')),
            'showroom' => $this->whenLoaded('user', function (): ?array {
                $showroom = $this->user?->showroom;
                if (! $showroom) {
                    return null;
                }

                $showroomStatus = $showroom->status instanceof ShowroomStatus
                    ? $showroom->status
                    : ShowroomStatus::tryFrom((int) $showroom->status);

                $contract = $showroom->activeContract;
                $contractStatus = $contract?->status instanceof ContractStatus
                    ? $contract->status
                    : ($contract?->status !== null ? ContractStatus::tryFrom((int) $contract->status) : null);

                $verification = $showroom->activeVerification;
                $verificationStatus = $verification?->status instanceof VerificationStatus
                    ? $verification->status
                    : ($verification?->status !== null ? VerificationStatus::tryFrom((int) $verification->status) : null);

                return [
                    'id' => (int) $showroom->id,
                    'name' => $showroom->name,
                    'slug' => $showroom->slug,
                    'logo' => MediaUrl::from($showroom->logo),
                    'status' => [
                        'value' => $showroomStatus?->value,
                        'label' => $showroomStatus?->label(),
                    ],
                    'branchesCount' => $showroom->relationLoaded('branches') ? $showroom->branches->count() : $showroom->branches()->count(),
                    'activeContract' => $contract ? [
                        'id' => (int) $contract->id,
                        'contractNumber' => $contract->contract_number,
                        'startedAt' => $contract->started_at?->toDateString(),
                        'endAt' => $contract->end_at?->toDateString(),
                        'amount' => (float) $contract->amount,
                        'maxRooms' => (int) $contract->max_rooms,
                        'maxPackages' => (int) $contract->max_packages,
                        'status' => [
                            'value' => $contractStatus?->value,
                            'label' => $contractStatus?->label(),
                        ],
                    ] : null,
                    'activeVerification' => $verification ? [
                        'id' => (int) $verification->id,
                        'month' => (int) $verification->month,
                        'monthlyPrice' => (float) $verification->monthly_price,
                        'totalAmount' => (float) $verification->total_amount,
                        'startAt' => $verification->start_at?->toDateString(),
                        'endAt' => $verification->end_at?->toDateString(),
                        'status' => [
                            'value' => $verificationStatus?->value,
                            'label' => $verificationStatus?->label(),
                        ],
                    ] : null,
                ];
            }),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
