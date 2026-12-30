<?php

namespace App\Services\V1\Admin;

use App\Enums\RegistrationStatus;
use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Enums\VerificationStatus;
use App\Exceptions\InvalidRegistrationActionException;
use App\Mail\VendorApprovedMail;
use App\Mail\VendorRejectedMail;
use App\Models\BusinessType;
use App\Models\Permission;
use App\Models\Showroom;
use App\Models\User;
use App\Models\VendorRegistration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class VendorRegistrationService
{
    /**
     * جلب قائمة طلبات التسجيل مع الفلترة بالحالة ونوع النشاط والتاريخ والبحث والترتيب
     *
     * @param  array<string, mixed>  $filters
     */
    public function getRegistrations(
        ?int $status = null,
        ?string $search = null,
        int $perPage = 15,
        array $filters = []
    ): LengthAwarePaginator {
        $query = VendorRegistration::query()
            ->with('businessType')
            ->when($status !== null, function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->when(! empty($filters['businessTypeId']), function (Builder $query) use ($filters): void {
                $query->where('business_type_id', (int) $filters['businessTypeId']);
            })
            ->when(! empty($filters['dateFrom']), function (Builder $query) use ($filters): void {
                $query->whereDate('created_at', '>=', $filters['dateFrom']);
            })
            ->when(! empty($filters['dateTo']), function (Builder $query) use ($filters): void {
                $query->whereDate('created_at', '<=', $filters['dateTo']);
            })
            ->when($search !== null && $search !== '', function (Builder $query) use ($search): void {
                $escapedSearch = addcslashes($search, '%_\\');
                $like = "%{$escapedSearch}%";

                $query->where(function (Builder $subQuery) use ($like): void {
                    $subQuery->where('registration_number', 'like', $like)
                        ->orWhere('vendor_name', 'like', $like)
                        ->orWhere('contact_name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like);
                });
            });

        if (($filters['sortBy'] ?? 'latest') === 'oldest') {
            $query->orderBy('id');
        } else {
            $query->orderByDesc('id');
        }

        return $query->paginate($perPage);
    }

    /**
     * Retrieve KPI counters and dropdown filter options for registrations.
     *
     * @return array{
     *     kpis: array<string, int>,
     *     filters: array<string, mixed>
     * }
     */
    public function getSummaryAndFilters(): array
    {
        $counts = VendorRegistration::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $kpis = [
            'total' => (int) $counts->sum(),
            'new' => (int) ($counts->get(RegistrationStatus::NEW->value) ?? 0),
            'underReview' => (int) ($counts->get(RegistrationStatus::UNDER_REVIEW->value) ?? 0),
            'contacted' => (int) ($counts->get(RegistrationStatus::CONTACTED->value) ?? 0),
            'qualified' => (int) ($counts->get(RegistrationStatus::QUALIFIED->value) ?? 0),
            'awaitingAgreement' => (int) ($counts->get(RegistrationStatus::AWAITING_AGREEMENT->value) ?? 0),
            'approved' => (int) ($counts->get(RegistrationStatus::APPROVED->value) ?? 0),
            'rejected' => (int) ($counts->get(RegistrationStatus::REJECTED->value) ?? 0),
            'closed' => (int) ($counts->get(RegistrationStatus::CLOSED->value) ?? 0),
        ];

        $statuses = array_map(
            static fn (RegistrationStatus $case): array => [
                'value' => $case->value,
                'name' => $case->name,
                'label' => $case->label(),
                'count' => (int) ($counts->get($case->value) ?? 0),
            ],
            RegistrationStatus::cases()
        );

        $businessTypes = BusinessType::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(static fn (BusinessType $type): array => [
                'id' => (int) $type->id,
                'name' => $type->localizedName(),
            ])
            ->values()
            ->all();

        return [
            'kpis' => $kpis,
            'filters' => [
                'statuses' => $statuses,
                'businessTypes' => $businessTypes,
            ],
        ];
    }

    /**
     * جلب تفاصيل طلب التسجيل بالمعرف أو برقم التسجيل مع السجل الزمني
     */
    public function getDetails(int|string $id): VendorRegistration
    {
        return VendorRegistration::query()
            ->with([
                'businessType',
                'user.showroom.activeContract',
                'user.showroom.activeVerification',
                'user.showroom.branches',
                'histories.changedBy',
            ])
            ->where(function (Builder $query) use ($id): void {
                if (is_numeric($id)) {
                    $query->where('id', (int) $id);
                } else {
                    $query->where('registration_number', $id);
                }
            })
            ->firstOrFail();
    }

    /**
     * تحديث مرحلة الطلب وتوثيق التغيير في السجل الزمني
     */
    public function changeStatus(
        int|string $id,
        int|RegistrationStatus $status,
        ?string $notes = null,
        ?User $adminUser = null
    ): VendorRegistration {
        return DB::transaction(function () use ($id, $status, $notes, $adminUser): VendorRegistration {
            $registration = $this->findForUpdate($id);

            $this->ensureNotFinalized($registration);

            $resolvedStatus = $status instanceof RegistrationStatus
                ? $status
                : RegistrationStatus::from($status);

            if ($registration->status === $resolvedStatus) {
                return $registration;
            }

            $registration->update([
                'status' => $resolvedStatus,
            ]);

            $registration->histories()->create([
                'status' => $resolvedStatus,
                'notes' => $notes,
                'changed_by' => $adminUser?->id,
            ]);

            return $registration;
        });
    }

    /**
     * اعتماد طلب التسجيل وإنشاء حساب المعرض وتوليد رابط التفعيل وإرسال الإيميل
     *
     * @return array{registration: VendorRegistration, user: User, setupUrl: string}
     */
    public function approveAndGenerateSetupLink(
        int|string $id,
        ?User $adminUser = null,
        ?string $notes = null
    ): array {
        return DB::transaction(function () use ($id, $adminUser, $notes): array {
            $registration = $this->findForUpdate($id);

            $this->ensureNotFinalized($registration);

            $existingUser = User::query()
                ->where('email', $registration->email)
                ->orWhere('phone', $registration->phone)
                ->exists();

            if ($existingUser) {
                throw new InvalidRegistrationActionException(__('vendor/registration.errors.user_already_exists'));
            }

            $user = User::create([
                'email' => $registration->email,
                'phone' => $registration->phone,
                'role' => UserScope::VENDOR,
                'manager_id' => null,
                'password' => Hash::make(Str::random(32)),
                'user_active' => UserActive::PENDING_PASSWORD,
            ]);

            $previousTeamId = getPermissionsTeamId();

            try {
                setPermissionsTeamId($user->id);
                $ownerRole = Role::findOrCreate('Owner', 'web');
                $vendorPermissions = Permission::forVendor()->where('guard_name', 'web')->get();

                if ($vendorPermissions->isNotEmpty()) {
                    $ownerRole->syncPermissions($vendorPermissions);
                }

                $user->syncRoles([$ownerRole]);
            } finally {
                setPermissionsTeamId($previousTeamId);
            }

            $token = Password::broker()->createToken($user);
            $frontendUrl = config('app.frontend_url', 'http://localhost:3000');
            $setupUrl = "{$frontendUrl}/vendor/set-password?token={$token}&email=".urlencode($user->email);

            $registration->update([
                'status' => RegistrationStatus::APPROVED,
                'user_id' => $user->id,
            ]);

            $registration->histories()->create([
                'status' => RegistrationStatus::APPROVED,
                'notes' => $notes,
                'changed_by' => $adminUser?->id,
            ]);

            DB::afterCommit(function () use ($user, $setupUrl, $registration): void {
                Mail::to($user->email)->send(new VendorApprovedMail($setupUrl, $registration->vendor_name));
            });

            return [
                'registration' => $registration,
                'user' => $user,
                'setupUrl' => $setupUrl,
            ];
        });
    }

    /**
     * رفض طلب التسجيل وتسجيل السبب في السجل الزمني وإرسال إيميل الرفض
     */
    public function rejectRegistration(
        int|string $id,
        string $reason,
        ?User $adminUser = null
    ): VendorRegistration {
        return DB::transaction(function () use ($id, $reason, $adminUser): VendorRegistration {
            $registration = $this->findForUpdate($id);

            $this->ensureNotFinalized($registration);

            $registration->update([
                'status' => RegistrationStatus::REJECTED,
            ]);

            $registration->histories()->create([
                'status' => RegistrationStatus::REJECTED,
                'notes' => $reason,
                'changed_by' => $adminUser?->id,
            ]);

            DB::afterCommit(function () use ($registration, $reason): void {
                Mail::to($registration->email)->send(new VendorRejectedMail($registration->vendor_name, $reason));
            });

            return $registration;
        });
    }

    /**
     * Complete onboarding setup for a registration: approve if needed, create showroom, branch, contract, and optional verification.
     *
     * @param  array<string, mixed>  $data
     */
    public function setupShowroom(
        int|string $id,
        array $data,
        ?UploadedFile $logo,
        ?UploadedFile $coverImage,
        ?UploadedFile $contractFile,
        User $adminUser,
        AdminShowroomService $showroomService
    ): VendorRegistration {
        return DB::transaction(function () use ($id, $data, $logo, $coverImage, $contractFile, $adminUser, $showroomService): VendorRegistration {
            $registration = $this->findForUpdate($id);

            if ($registration->status === RegistrationStatus::REJECTED || $registration->status === RegistrationStatus::CLOSED) {
                throw new InvalidRegistrationActionException(__('vendor/registration.errors.already_finalized'));
            }

            if ($registration->user_id === null) {
                $approved = $this->approveAndGenerateSetupLink(
                    id: $registration->id,
                    adminUser: $adminUser,
                    notes: $data['notes'] ?? null
                );
                $registration = $approved['registration'];
            }

            $showroomPayload = array_merge($data, [
                'vendorRegistrationId' => $registration->id,
            ]);

            $showroom = $showroomService->createShowroom(
                data: $showroomPayload,
                logo: $logo,
                coverImage: $coverImage,
                contractFile: $contractFile,
                adminUser: $adminUser
            );

            if (! empty($data['verification']) && is_array($data['verification'])) {
                $ver = $data['verification'];
                $month = (int) $ver['month'];
                $monthlyPrice = (float) $ver['monthlyPrice'];
                $verStatus = isset($ver['status'])
                    ? VerificationStatus::from((int) $ver['status'])
                    : VerificationStatus::APPROVED;

                $showroom->verifications()->create([
                    'month' => $month,
                    'monthly_price' => $monthlyPrice,
                    'total_amount' => round($month * $monthlyPrice, 2),
                    'status' => $verStatus,
                    'start_at' => $verStatus === VerificationStatus::APPROVED ? now()->toDateString() : null,
                    'end_at' => $verStatus === VerificationStatus::APPROVED ? now()->addMonths($month)->toDateString() : null,
                ]);
            }

            return $this->getDetails($registration->id);
        });
    }

    private function findForUpdate(int|string $id): VendorRegistration
    {
        return VendorRegistration::query()
            ->where(function (Builder $query) use ($id): void {
                if (is_numeric($id)) {
                    $query->where('id', (int) $id);
                } else {
                    $query->where('registration_number', $id);
                }
            })
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function ensureNotFinalized(VendorRegistration $registration): void
    {
        if (in_array($registration->status, [RegistrationStatus::APPROVED, RegistrationStatus::REJECTED], true)) {
            throw new InvalidRegistrationActionException(__('vendor/registration.errors.already_finalized'));
        }
    }
}
