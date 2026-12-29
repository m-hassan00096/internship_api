<?php

namespace App\Services\V1\Admin;

use App\Enums\ContractStatus;
use App\Enums\ShowroomStatus;
use App\Exceptions\ShowroomActionException;
use App\Models\Showroom;
use App\Models\ShowroomContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class AdminCommercialAccountService
{
    /**
     * Retrieve commercial accounts, contract limits, usage percentages, and KPIs.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     kpis: array<string, mixed>,
     *     filters: array<string, mixed>,
     *     paginator: LengthAwarePaginator
     * }
     */
    public function listAccounts(array $filters = []): array
    {
        $query = Showroom::query()
            ->with(['activeContract', 'activeVerification', 'user'])
            ->withCount(['rooms', 'packages']);

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhereHas('activeContract', fn (Builder $cq): Builder => $cq->where('contract_number', 'like', "%{$search}%"));
            });
        }

        if (isset($filters['contractStatus']) && $filters['contractStatus'] !== '' && $filters['contractStatus'] !== 'all') {
            $contractStatus = (int) $filters['contractStatus'];
            $query->whereHas('activeContract', fn (Builder $cq): Builder => $cq->where('status', $contractStatus));
        }

        $limitStatus = (string) ($filters['limitStatus'] ?? 'all');
        if ($limitStatus === 'exceeded') {
            $query->whereHas('activeContract', function (Builder $cq): void {
                $cq->whereRaw('(SELECT COUNT(*) FROM rooms WHERE rooms.showrooms_id = showrooms.id) >= showrooms_contract.max_rooms')
                    ->orWhereRaw('(SELECT COUNT(*) FROM packages WHERE packages.showrooms_id = showrooms.id) >= showrooms_contract.max_packages');
            });
        } elseif ($limitStatus === 'near_limit') {
            $query->whereHas('activeContract', function (Builder $cq): void {
                $cq->where(function (Builder $sub): void {
                    $sub->where('max_rooms', '>', 0)
                        ->whereRaw('(SELECT COUNT(*) FROM rooms WHERE rooms.showrooms_id = showrooms.id) >= (showrooms_contract.max_rooms * 0.8)');
                })->orWhere(function (Builder $sub): void {
                    $sub->where('max_packages', '>', 0)
                        ->whereRaw('(SELECT COUNT(*) FROM packages WHERE packages.showrooms_id = showrooms.id) >= (showrooms_contract.max_packages * 0.8)');
                });
            });
        }

        $perPage = max(1, min((int) ($filters['perPage'] ?? 10), 100));
        $paginator = $query->latest('id')->paginate($perPage);

        $today = now()->toDateString();
        $soon = now()->addDays(30)->toDateString();

        $activeContractsQuery = ShowroomContract::query()->where('status', ContractStatus::ACTIVE->value);
        $totalPortfolioValue = (float) (clone $activeContractsQuery)->sum('amount');
        $activeContractsCount = (clone $activeContractsQuery)->count();
        $expiringSoonCount = (clone $activeContractsQuery)
            ->whereBetween('end_at', [$today, $soon])
            ->count();

        $nearLimitCount = Showroom::query()
            ->whereHas('activeContract', function (Builder $cq): void {
                $cq->where(function (Builder $sub): void {
                    $sub->where('max_rooms', '>', 0)
                        ->whereRaw('(SELECT COUNT(*) FROM rooms WHERE rooms.showrooms_id = showrooms.id) >= (showrooms_contract.max_rooms * 0.8)');
                })->orWhere(function (Builder $sub): void {
                    $sub->where('max_packages', '>', 0)
                        ->whereRaw('(SELECT COUNT(*) FROM packages WHERE packages.showrooms_id = showrooms.id) >= (showrooms_contract.max_packages * 0.8)');
                });
            })
            ->count();

        $contractStatuses = array_map(
            static fn (ContractStatus $status): array => [
                'value' => $status->value,
                'name' => $status->name,
                'label' => $status->label(),
            ],
            ContractStatus::cases()
        );

        return [
            'kpis' => [
                'totalAccounts' => Showroom::where('status', '!=', ShowroomStatus::DRAFT->value)->count(),
                'activeContracts' => $activeContractsCount,
                'expiringSoon' => $expiringSoonCount,
                'nearLimitAccounts' => $nearLimitCount,
                'totalPortfolioValue' => $totalPortfolioValue,
            ],
            'filters' => [
                'contractStatuses' => $contractStatuses,
                'limitStatuses' => ['all', 'near_limit', 'exceeded'],
            ],
            'paginator' => $paginator,
        ];
    }

    /**
     * Update max rooms and max packages limits on the showroom's active contract.
     */
    public function updateLimits(int|string $showroomId, int $maxRooms, int $maxPackages): Showroom
    {
        $showroom = Showroom::query()
            ->with(['activeContract', 'activeVerification'])
            ->withCount(['rooms', 'packages'])
            ->findOrFail($showroomId);

        $contract = $showroom->activeContract;
        if (! $contract) {
            throw new ShowroomActionException(__('vendor/showroom.errors.no_active_contract'));
        }

        $contract->update([
            'max_rooms' => $maxRooms,
            'max_packages' => $maxPackages,
        ]);

        return $showroom->fresh(['activeContract', 'activeVerification'])->loadCount(['rooms', 'packages']);
    }
}
