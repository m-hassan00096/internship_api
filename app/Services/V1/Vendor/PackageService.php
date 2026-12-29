<?php

namespace App\Services\V1\Vendor;

use App\Enums\PackageStatus;
use App\Exceptions\PackageActionException;
use App\Exceptions\ShowroomLimitExceededException;
use App\Models\Package;
use App\Models\Showroom;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PackageService
{
    public function __construct(
        private ShowroomService $showroomService
    ) {}

    /**
     * قائمة باقات المعرض مع الفلترة والترتيب والترقيم
     *
     * @param  array<string, mixed>  $filters
     */
    public function listPackages(User $user, array $filters = []): LengthAwarePaginator
    {
        $showroom = $this->showroomService->getShowroom($user);

        return $this->paginateShowroomPackages($showroom, $filters);
    }

    /**
     * جلب قائمة باقات المعرض مع الكوتا لشاشة الجدول
     *
     * @param  array<string, mixed>  $filters
     * @return array{quota: array{used: int, max: int, remaining: int}, paginator: LengthAwarePaginator}
     */
    public function getPackagesIndexData(User $user, array $filters = []): array
    {
        $showroom = $this->showroomService->getShowroom($user);
        $usedPackages = $showroom->packages()->count();
        $maxPackages = (int) ($showroom->activeContract?->max_packages ?? 0);

        return [
            'quota' => [
                'used' => $usedPackages,
                'max' => $maxPackages,
                'remaining' => max(0, $maxPackages - $usedPackages),
            ],
            'paginator' => $this->paginateShowroomPackages($showroom, $filters),
        ];
    }

    /**
     * جلب باقة محددة مع التحقق من ملكيتها للمعرض
     */
    public function getPackage(User $user, int $id): Package
    {
        $showroom = $this->showroomService->getShowroom($user);

        $package = $showroom->packages()
            ->with(['rooms.primaryImage', 'rooms.components'])
            ->withCount('rooms')
            ->find($id);

        if (! $package) {
            throw new PackageActionException(__('vendor/package.errors.not_found'));
        }

        return $package;
    }

    /**
     * إنشاء باقة جديدة (دعم الخطوة الأولى كمسودة بدون غرف أو إنشاء كامل)
     *
     * @param  array<string, mixed>  $data
     */
    public function createPackage(User $user, array $data): Package
    {
        $showroom = $this->showroomService->getShowroom($user);

        $contract = $showroom->activeContract;
        if ($contract && $contract->max_packages > 0) {
            $currentPackagesCount = $showroom->packages()->count();
            if ($currentPackagesCount >= $contract->max_packages) {
                throw new ShowroomLimitExceededException(__('vendor/showroom.errors.package_limit_exceeded'));
            }
        }

        $roomsData = $data['rooms'] ?? [];
        if ($roomsData !== []) {
            $roomIds = collect($roomsData)->pluck('id')->unique();
            $validCount = $showroom->rooms()->whereIn('id', $roomIds)->count();
            if ($validCount !== $roomIds->count()) {
                throw new PackageActionException(__('vendor/package.errors.invalid_rooms'));
            }
        }

        $status = isset($data['status'])
            ? ($data['status'] instanceof PackageStatus ? $data['status'] : PackageStatus::from((int) $data['status']))
            : PackageStatus::DRAFT;

        if ($status === PackageStatus::PUBLISHED) {
            $this->ensureReadyToPublish(
                null,
                isset($data['price']) ? (float) $data['price'] : 0.0,
                count($roomsData)
            );
        }

        $imagePath = null;
        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            $imagePath = $data['image']->store('packages', 'public');
        }

        $publishedAt = $status === PackageStatus::PUBLISHED ? now() : null;

        return DB::transaction(function () use ($showroom, $data, $imagePath, $status, $publishedAt, $roomsData) {
            /** @var Package $package */
            $package = $showroom->packages()->create([
                'name' => $data['name'],
                'sku' => $data['sku'] ?? null,
                'description' => $data['description'] ?? '',
                'image_path' => $imagePath,
                'price' => $data['price'] ?? null,
                'status' => $status,
                'current_step' => $data['currentStep'] ?? 1,
                'published_at' => $publishedAt,
            ]);

            if ($roomsData !== []) {
                $attach = [];
                foreach ($roomsData as $index => $item) {
                    $attach[$item['id']] = [
                        'sort_order' => $item['sortOrder'] ?? ($index + 1),
                    ];
                }

                $package->rooms()->attach($attach);
            }

            return $package->load(['rooms.primaryImage'])->loadCount('rooms');
        });
    }

    /**
     * تعديل بيانات باقة
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePackage(User $user, int $id, array $data): Package
    {
        $package = $this->getPackage($user, $id);
        $showroom = $this->showroomService->getShowroom($user);

        if (isset($data['rooms']) && $data['rooms'] !== []) {
            $roomsData = $data['rooms'];
            $roomIds = collect($roomsData)->pluck('id')->unique();

            $validCount = $showroom->rooms()->whereIn('id', $roomIds)->count();
            if ($validCount !== $roomIds->count()) {
                throw new PackageActionException(__('vendor/package.errors.invalid_rooms'));
            }
        }

        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            if ($package->image_path && Storage::disk('public')->exists($package->image_path)) {
                Storage::disk('public')->delete($package->image_path);
            }
            $data['image_path'] = $data['image']->store('packages', 'public');
        }

        if (isset($data['status'])) {
            $newStatus = $data['status'] instanceof PackageStatus
                ? $data['status']
                : PackageStatus::from((int) $data['status']);

            if ($newStatus === PackageStatus::PUBLISHED) {
                $effectivePrice = array_key_exists('price', $data)
                    ? (float) ($data['price'] ?? 0)
                    : (float) ($package->price ?? 0);
                $effectiveRoomsCount = isset($data['rooms']) ? count($data['rooms']) : null;

                $this->ensureReadyToPublish($package, $effectivePrice, $effectiveRoomsCount);

                if (is_null($package->published_at)) {
                    $data['published_at'] = now();
                }
            }
            $data['status'] = $newStatus;
        }

        return DB::transaction(function () use ($package, $data) {
            if (array_key_exists('description', $data) && $data['description'] === null) {
                $data['description'] = '';
            }

            if (array_key_exists('currentStep', $data)) {
                $data['current_step'] = $data['currentStep'];
                unset($data['currentStep']);
            }

            $package->update(collect($data)->except(['rooms', 'image'])->all());

            if (array_key_exists('rooms', $data) && is_array($data['rooms'])) {
                $sync = [];
                foreach ($data['rooms'] as $index => $item) {
                    $sync[$item['id']] = [
                        'sort_order' => $item['sortOrder'] ?? ($index + 1),
                    ];
                }
                $package->rooms()->sync($sync);
            }

            return $package->fresh(['rooms.primaryImage'])->loadCount('rooms');
        });
    }

    /**
     * حذف باقة
     */
    public function deletePackage(User $user, int $id): void
    {
        $package = $this->getPackage($user, $id);

        if ($package->image_path && Storage::disk('public')->exists($package->image_path)) {
            Storage::disk('public')->delete($package->image_path);
        }

        $package->delete();
    }

    /**
     * تغيير حالة الباقة
     */
    public function changeStatus(User $user, int $id, PackageStatus $status): Package
    {
        $package = $this->getPackage($user, $id);

        if ($status === PackageStatus::PUBLISHED) {
            $this->ensureReadyToPublish($package);
        }

        $update = ['status' => $status];
        if ($status === PackageStatus::PUBLISHED && is_null($package->published_at)) {
            $update['published_at'] = now();
        }

        $package->update($update);

        return $package->fresh(['rooms.primaryImage'])->loadCount('rooms');
    }

    /**
     * تطبيق الفلاتر والترتيب على باقات المعرض
     *
     * @param  array<string, mixed>  $filters
     */
    private function paginateShowroomPackages(Showroom $showroom, array $filters = []): LengthAwarePaginator
    {
        $query = $showroom->packages()
            ->withCount('rooms');

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== 'all') {
            $status = strtolower((string) $filters['status']);
            if ($status === 'draft' || $status === (string) PackageStatus::DRAFT->value) {
                $query->where('status', PackageStatus::DRAFT);
            } elseif ($status === 'published' || $status === (string) PackageStatus::PUBLISHED->value) {
                $query->where('status', PackageStatus::PUBLISHED);
            } elseif ($status === 'archived' || $status === (string) PackageStatus::ARCHIVED->value) {
                $query->where('status', PackageStatus::ARCHIVED);
            }
        }

        if (! empty($filters['categoryId']) && $filters['categoryId'] !== 'all') {
            $categoryId = (int) $filters['categoryId'];
            $query->whereHas('rooms', fn ($rq) => $rq->where('category_id', $categoryId));
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        match ($filters['sortBy'] ?? 'latest') {
            'oldest' => $query->orderBy('updated_at', 'asc')->orderBy('id', 'asc'),
            'price_asc' => $query->orderBy('price', 'asc')->orderByDesc('id'),
            'price_desc' => $query->orderBy('price', 'desc')->orderByDesc('id'),
            'name_asc' => $query->orderBy('name', 'asc'),
            'name_desc' => $query->orderBy('name', 'desc'),
            default => $query->orderByDesc('updated_at')->orderByDesc('id'),
        };

        $perPage = (int) ($filters['perPage'] ?? 8);

        return $query->paginate($perPage);
    }

    /**
     * التحقق من جاهزية الباقة للنشر (وجود غرف وسعر أكبر من صفر).
     */
    private function ensureReadyToPublish(?Package $package, ?float $effectivePrice = null, ?int $incomingRoomsCount = null): void
    {
        $roomsCount = $incomingRoomsCount ?? ($package ? $package->rooms()->count() : 0);
        if ($roomsCount === 0) {
            throw new PackageActionException(__('vendor/package.errors.empty_rooms_cannot_publish'));
        }

        $price = $effectivePrice ?? (float) ($package?->price ?? 0);
        if ($price <= 0) {
            throw new PackageActionException(__('vendor/package.errors.price_required_to_publish'));
        }
    }
}
