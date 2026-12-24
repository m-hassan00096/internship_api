<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Helpers\ApiResponse;
use App\Helpers\CsvResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\ListAuditLogsRequest;
use App\Http\Requests\V1\Admin\ViewAuditLogRequest;
use App\Http\Resources\V1\Admin\AdminAuditLogResource;
use App\Models\AuditLog;
use App\Services\V1\Admin\AdminAuditLogService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function __construct(
        private AdminAuditLogService $auditLogService
    ) {}

    /**
     * Display paginated audit logs with KPIs and filters.
     */
    public function index(ListAuditLogsRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->auditLogService->getLogsList($request->validated()),
            __('admin/audit_logs.messages.retrieved')
        );
    }

    /**
     * Export filtered audit logs as UTF-8 CSV.
     */
    public function export(ListAuditLogsRequest $request): StreamedResponse
    {
        $logs = $this->auditLogService->exportLogs($request->validated());

        $headers = [
            'ID',
            'Actor',
            'Actor Email',
            'Module',
            'Action',
            'Description',
            'IP Address',
            'Created At',
        ];

        $rows = $logs->map(static fn (AuditLog $log): array => [
            $log->id,
            $log->user?->name ?? '',
            $log->user?->email ?? '',
            $log->module,
            $log->action,
            $log->description,
            $log->ip_address ?? '',
            $log->created_at?->toDateTimeString() ?? '',
        ]);

        return CsvResponse::download('admin-audit-logs-'.now()->format('Y-m-d').'.csv', $headers, $rows);
    }

    /**
     * Display single audit log details.
     */
    public function show(ViewAuditLogRequest $request, int $id): JsonResponse
    {
        $log = $this->auditLogService->getLogDetail($id);

        return ApiResponse::success(
            new AdminAuditLogResource($log),
            __('admin/audit_logs.messages.detail_retrieved')
        );
    }
}
