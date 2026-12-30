<?php

namespace App\Services\V1\Vendor;

use App\Enums\UserScope;
use App\Enums\VerificationStatus;
use App\Exceptions\ShowroomActionException;
use App\Exceptions\ShowroomVerificationException;
use App\Models\Showroom;
use App\Models\ShowroomBranch;
use App\Models\ShowroomContract;
use App\Models\ShowroomVerification;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ShowroomService
{
    public const MONTHLY_VERIFICATION_PRICE = 1500.00;

    /**
     * جلب المعرض التابع للمستخدم (سواء كان المالك أو موظف تابع للمالك)
     */
    public function getShowroom(User $user): Showroom
    {
        $ownerId = $user->manager_id ?? $user->id;

        $showroom = Showroom::query()
            ->with(['businessType', 'activeVerification'])
            ->where('user_id', $ownerId)
            ->first();

        if (! $showroom) {
            throw new ShowroomActionException(__('vendor/showroom.errors.not_found'));
        }

        return $showroom;
    }

    /**
     * تحديث بيانات وهوية المعرض (الصور، الاسم، النشاط، النبذة، التواصل)
     *
     * @param  array<string, mixed>  $data
     */
    public function updateShowroom(User $user, array $data): Showroom
    {
        $showroom = $this->getShowroom($user);

        $payload = [];

        if (array_key_exists('name', $data)) {
            $payload['name'] = $data['name'];
        }

        if (array_key_exists('businessTypeId', $data)) {
            $payload['business_type_id'] = $data['businessTypeId'];
        }

        if (array_key_exists('bio', $data)) {
            $payload['bio'] = $data['bio'];
        }

        if (array_key_exists('phone', $data)) {
            $payload['phone'] = $data['phone'];
        }

        if (array_key_exists('whatsapp', $data)) {
            $payload['whatsapp'] = $data['whatsapp'];
        }

        if (array_key_exists('logo', $data)) {
            $payload['logo'] = $this->resolveMediaUpdate(
                $data['logo'],
                $showroom->logo,
                'showrooms/'.$showroom->id.'/logo'
            );
        }

        if (array_key_exists('coverImage', $data)) {
            $payload['cover_image'] = $this->resolveMediaUpdate(
                $data['coverImage'],
                $showroom->cover_image,
                'showrooms/'.$showroom->id.'/cover'
            );
        }

        if ($payload !== []) {
            $showroom->update($payload);
        }

        return $this->getShowroom($user);
    }

    /**
     * جلب تفاصيل العقد الساري للمعرض مع نسب الاستخدام
     */
    public function getContract(User $user): ShowroomContract
    {
        $showroom = $this->getShowroom($user)->loadCount(['rooms', 'packages']);

        $contract = $showroom->activeContract()->first()
            ?? $showroom->contracts()->first();

        if (! $contract) {
            throw new ShowroomActionException(__('vendor/showroom.errors.no_active_contract'));
        }

        $contract->setRelation('showroom', $showroom);

        return $contract;
    }

    /**
     * جلب بيانات العقد الحالي، نسب الاستخدام التفصيلية، التوثيق، وسجل العقود السابقة
     *
     * @return array<string, mixed>
     */
    public function getContractAndUsageOverview(User $user): array
    {
        $showroom = $this->getShowroom($user)->loadCount(['rooms', 'packages']);

        $contracts = $showroom->contracts()
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->get();

        $activeContract = $showroom->activeContract()->first() ?? $contracts->first();
        if ($activeContract) {
            $activeContract->setRelation('showroom', $showroom);
        }

        $usedRooms = (int) ($showroom->rooms_count ?? 0);
        $usedPackages = (int) ($showroom->packages_count ?? 0);
        $maxRooms = (int) ($activeContract?->max_rooms ?? 0);
        $maxPackages = (int) ($activeContract?->max_packages ?? 0);

        $ownerId = (int) ($user->manager_id ?? $user->id);
        $teamUsed = User::query()
            ->where('role', UserScope::VENDOR)
            ->where(function ($q) use ($ownerId): void {
                $q->where('id', $ownerId)->orWhere('manager_id', $ownerId);
            })
            ->count();

        $verification = $this->getVerificationOverview($user);

        return [
            'activeContract' => $activeContract,
            'usage' => [
                'rooms' => [
                    'used' => $usedRooms,
                    'max' => $maxRooms,
                    'remaining' => max(0, $maxRooms - $usedRooms),
                    'percentage' => $maxRooms > 0 ? round(($usedRooms / $maxRooms) * 100, 1) : 0.0,
                ],
                'packages' => [
                    'used' => $usedPackages,
                    'max' => $maxPackages,
                    'remaining' => max(0, $maxPackages - $usedPackages),
                    'percentage' => $maxPackages > 0 ? round(($usedPackages / $maxPackages) * 100, 1) : 0.0,
                ],
                'teamMembers' => [
                    'used' => $teamUsed,
                    'max' => 10,
                    'remaining' => max(0, 10 - $teamUsed),
                    'percentage' => round(($teamUsed / 10) * 100, 1),
                ],
            ],
            'verification' => $verification,
            'history' => $contracts,
        ];
    }

    /**
     * تقديم طلب توثيق جديد للمعرض بالعلامة الزرقاء
     */
    public function applyVerification(User $user, int $month, float $monthlyPrice = self::MONTHLY_VERIFICATION_PRICE): ShowroomVerification
    {
        $showroom = $this->getShowroom($user);

        $hasPending = $showroom->verifications()
            ->where('status', VerificationStatus::PENDING->value)
            ->exists();

        if ($hasPending) {
            throw new ShowroomVerificationException(__('vendor/showroom.errors.pending_verification_exists'));
        }

        if ($showroom->isVerified()) {
            throw new ShowroomVerificationException(__('vendor/showroom.errors.already_verified'));
        }

        $totalAmount = $month * $monthlyPrice;

        return $showroom->verifications()->create([
            'month' => $month,
            'monthly_price' => $monthlyPrice,
            'total_amount' => $totalAmount,
            'status' => VerificationStatus::PENDING,
        ]);
    }

    /**
     * جلب آخر طلب توثيق للمعرض
     */
    public function getLatestVerification(User $user): ?ShowroomVerification
    {
        $showroom = $this->getShowroom($user);

        return $showroom->verifications()->first();
    }

    /**
     * جلب حالة التوثيق الحالية وسجل التوثيق وإجمالي المدفوعات
     *
     * @return array{
     *     isVerified: int,
     *     monthlyPrice: float,
     *     current: ShowroomVerification|null,
     *     history: Collection<int, ShowroomVerification>,
     *     totalPaidAmount: float
     * }
     */
    public function getVerificationOverview(User $user): array
    {
        $showroom = $this->getShowroom($user);
        $verifications = $showroom->verifications()->get();

        $totalPaidAmount = (float) $verifications
            ->where('status', VerificationStatus::APPROVED)
            ->sum('total_amount');

        return [
            'isVerified' => $showroom->isVerified() ? 1 : 0,
            'monthlyPrice' => self::MONTHLY_VERIFICATION_PRICE,
            'current' => $showroom->activeVerification ?? $verifications->first(),
            'history' => $verifications,
            'totalPaidAmount' => $totalPaidAmount,
        ];
    }

    /**
     * جلب فروع المعرض
     *
     * @return Collection<int, ShowroomBranch>
     */
    public function listBranches(User $user): Collection
    {
        $showroom = $this->getShowroom($user);

        return $showroom->branches;
    }

    /**
     * جلب فرع محدد تابع لمعرض المستخدم
     */
    public function getBranch(User $user, int $branchId): ShowroomBranch
    {
        $showroom = $this->getShowroom($user);

        $branch = $showroom->branches()->find($branchId);
        if (! $branch) {
            throw new ShowroomActionException(__('vendor/showroom.errors.branch_not_found'));
        }

        return $branch;
    }

    /**
     * حفظ صورة مرفوعة جديدة وحذف القديمة إن كانت محلية.
     */
    private function resolveMediaUpdate(mixed $incoming, ?string $currentPath, string $directory): ?string
    {
        if ($incoming instanceof UploadedFile) {
            if ($currentPath && ! str_starts_with($currentPath, 'http')) {
                Storage::disk('public')->delete($currentPath);
            }

            return $incoming->store($directory, 'public');
        }

        return $incoming !== null ? (string) $incoming : null;
    }
}
