<?php

namespace App\Http\Resources\V1\Vendor;

use App\Enums\ContractStatus;
use App\Helpers\MediaUrl;
use App\Models\ShowroomContract;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ShowroomContract
 */
class ShowroomContractResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof ContractStatus
            ? $this->status
            : ContractStatus::tryFrom((int) $this->status);

        $daysRemaining = $this->end_at ? (int) max(0, now()->diffInDays($this->end_at, false)) : 0;

        $usage = null;
        if ($this->relationLoaded('showroom') && $this->showroom) {
            $usedRooms = (int) ($this->showroom->rooms_count ?? $this->showroom->rooms()->count());
            $usedPackages = (int) ($this->showroom->packages_count ?? $this->showroom->packages()->count());
            $maxRooms = (int) $this->max_rooms;
            $maxPackages = (int) $this->max_packages;

            $usage = [
                'rooms' => [
                    'used' => $usedRooms,
                    'max' => $maxRooms,
                    'remaining' => max(0, $maxRooms - $usedRooms),
                ],
                'packages' => [
                    'used' => $usedPackages,
                    'max' => $maxPackages,
                    'remaining' => max(0, $maxPackages - $usedPackages),
                ],
            ];
        }

        return [
            'id' => $this->id,
            'contractNumber' => $this->contract_number,
            'startedAt' => $this->started_at?->toDateString(),
            'endAt' => $this->end_at?->toDateString(),
            'isExpired' => ($this->end_at ? $this->isExpired() : false) ? 1 : 0,
            'daysRemaining' => $daysRemaining,
            'amount' => (float) $this->amount,
            'maxRooms' => (int) $this->max_rooms,
            'maxPackages' => (int) $this->max_packages,
            'usage' => $this->when($usage !== null, $usage),
            'contractFile' => MediaUrl::from($this->contract_file),
            'status' => [
                'value' => $status?->value,
                'name' => $status?->name,
                'label' => $status?->label(),
            ],
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
