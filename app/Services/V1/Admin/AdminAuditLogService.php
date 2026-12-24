<?php

namespace App\Services\V1\Admin;

use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Http\Resources\V1\Admin\AdminAuditLogResource;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AdminAuditLogService
{
    /**
     * Record an audit log entry for an administrative action.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        ?User $actor,
        string $module,
        string $action,
        string $description,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?Request $request = null,
        bool $isSensitive = false,
        int $statusCode = 200,
        ?string $targetRef = null,
        ?string $note = null
    ): AuditLog {
        $req = $request ?? request();
        $timestamp = now()->toIso8601String();
        $signatureHash = 'sha256:'.hash('sha256', implode('|', [
            (string) ($actor?->id ?? 'system'),
            $module,
            $action,
            $timestamp,
        ]));

        return AuditLog::create([
            'user_id' => $actor?->id,
            'module' => $module,
            'action' => $action,
            'description' => mb_substr($description, 0, 500),
            'note' => $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 1000) : null,
            'is_sensitive' => $isSensitive,
            'status_code' => $statusCode,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'target_ref' => $targetRef,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent() ? mb_substr((string) $req->userAgent(), 0, 500) : null,
            'signature_hash' => $signatureHash,
        ]);
    }

    /**
     * List paginated audit logs with KPIs and dropdown filter options.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getLogsList(array $filters = []): array
    {
        $todayDate = now()->toDateString();

        $total = AuditLog::count();
        $todayCount = AuditLog::whereDate('created_at', $todayDate)->count();
        $sensitiveCount = AuditLog::where('is_sensitive', true)->count();
        $activeAdminsToday = AuditLog::whereDate('created_at', $todayDate)
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->count('user_id');
        $totalAdmins = User::where('role', UserScope::ADMIN)
            ->where('user_active', UserActive::ACTIVE)
            ->count();
        $rejectedAttempts = AuditLog::whereIn('status_code', [401, 403])->count();

        $perPage = (int) ($filters['perPage'] ?? 15);
        $paginator = $this->buildFilteredQuery($filters)->paginate($perPage);

        $modules = AuditLog::query()
            ->select('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module')
            ->map(static function (string $module): array {
                $label = __('admin/audit_logs.modules.'.$module);

                return [
                    'key' => $module,
                    'label' => $label === 'admin/audit_logs.modules.'.$module ? $module : $label,
                ];
            })
            ->values()
            ->all();

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->values()
            ->all();

        $actionOptions = collect($actions)
            ->map(static fn (string $action): array => [
                'key' => $action,
                'label' => self::resolveActionLabel($action),
            ])
            ->values()
            ->all();

        $admins = User::query()
            ->where('role', UserScope::ADMIN)
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(static fn (User $admin): array => [
                'id' => (int) $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
            ])
            ->values()
            ->all();

        return [
            'kpis' => [
                'total' => $total,
                'today' => $todayCount,
                'sensitiveCount' => $sensitiveCount,
                'uniqueAdmins' => $activeAdminsToday,
                'totalAdmins' => $totalAdmins,
                'rejectedAttempts' => $rejectedAttempts,
            ],
            'filters' => [
                'modules' => $modules,
                'actions' => $actions,
                'actionOptions' => $actionOptions,
                'admins' => $admins,
            ],
            'items' => AdminAuditLogResource::collection($paginator->items()),
            'pagination' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    /**
     * Resolve a localized human-readable label for an audit log action.
     */
    public static function resolveActionLabel(string $action, int $statusCode = 200): string
    {
        $actions = __('admin/audit_logs.actions');

        if (in_array($statusCode, [401, 403], true)) {
            if (is_array($actions) && isset($actions['access_denied']) && is_string($actions['access_denied'])) {
                return $actions['access_denied'];
            }

            return 'Access Denied';
        }

        if (is_array($actions) && isset($actions[$action]) && is_string($actions[$action])) {
            return $actions[$action];
        }

        return $action;
    }

    /**
     * Export filtered audit logs for reporting.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, AuditLog>
     */
    public function exportLogs(array $filters = []): Collection
    {
        return $this->buildFilteredQuery($filters)->get();
    }

    /**
     * Retrieve a single audit log entry with actor details.
     */
    public function getLogDetail(int|string $id): AuditLog
    {
        return AuditLog::with(['user.roles'])->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildFilteredQuery(array $filters = []): Builder
    {
        $query = AuditLog::query()->with(['user.roles']);

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $numericLogId = preg_replace('/^#?LOG-0*/i', '', $search);

            $query->where(function (Builder $q) use ($search, $numericLogId): void {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhere('module', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('target_ref', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $uq) use ($search): void {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });

                if (is_string($numericLogId) && ctype_digit($numericLogId)) {
                    $q->orWhere('id', (int) $numericLogId);
                }
            });
        }

        if (! empty($filters['module']) && $filters['module'] !== 'all') {
            $query->where('module', $filters['module']);
        }

        if (! empty($filters['action']) && $filters['action'] !== 'all') {
            $query->where('action', 'like', '%'.trim((string) $filters['action']).'%');
        }

        if (! empty($filters['userId'])) {
            $query->where('user_id', (int) $filters['userId']);
        }

        if (array_key_exists('isSensitive', $filters) && $filters['isSensitive'] !== null) {
            $query->where('is_sensitive', (bool) $filters['isSensitive']);
        }

        if (! empty($filters['date'])) {
            $query->whereDate('created_at', $filters['date']);
        } else {
            if (! empty($filters['dateFrom'])) {
                $query->whereDate('created_at', '>=', $filters['dateFrom']);
            }

            if (! empty($filters['dateTo'])) {
                $query->whereDate('created_at', '<=', $filters['dateTo']);
            }
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }
}
