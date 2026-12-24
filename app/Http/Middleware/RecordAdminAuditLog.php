<?php

namespace App\Http\Middleware;

use App\Enums\UserScope;
use App\Models\User;
use App\Services\V1\Admin\AdminAuditLogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordAdminAuditLog
{
    private const MUTATING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    private const SKIP_ROUTE_NAMES = [
        'admin.settings.update',
        'admin.settings.notifications.rules.update',
        'admin.settings.notifications.templates.update',
    ];

    private const SENSITIVE_ROUTE_NAMES = [
        'admin.roles.permissions.update',
        'admin.showrooms.update-status',
        'admin.staff.store',
        'admin.staff.update',
        'admin.staff.destroy',
        'admin.users.update-status',
    ];

    private const REDACTED_KEYS = [
        'password',
        'passwordconfirmation',
        'currentpassword',
        'newpassword',
        'token',
        'accesstoken',
        'refreshtoken',
        'idtoken',
        'remembertoken',
        'authorization',
        'apikey',
        'clientsecret',
        'secret',
        'otp',
        'otpcode',
    ];

    public function __construct(
        private AdminAuditLogService $auditLogService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $statusCode = $response->getStatusCode();

        $isMutatingSuccess = in_array($request->method(), self::MUTATING_METHODS, true)
            && $statusCode >= 200
            && $statusCode < 300;

        $isRejectedAccess = in_array($statusCode, [401, 403], true);

        if (! $isMutatingSuccess && ! $isRejectedAccess) {
            return $response;
        }

        $user = $request->user();
        if (! $user instanceof User || $user->role !== UserScope::ADMIN) {
            return $response;
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        if ($isMutatingSuccess && in_array($routeName, self::SKIP_ROUTE_NAMES, true)) {
            return $response;
        }

        $module = $this->resolveModule($routeName, $request->path());
        $action = $routeName !== '' ? $routeName : $request->method().' /'.$request->path();
        $payload = $this->redactPayload($request->input());
        $isSensitive = $isRejectedAccess || in_array($routeName, self::SENSITIVE_ROUTE_NAMES, true);
        $targetRef = $this->resolveTargetRef($request, $module);
        $note = $this->resolveNote($request);

        try {
            $this->auditLogService->record(
                actor: $user,
                module: $module,
                action: $action,
                description: $request->method().' '.$request->path(),
                oldValues: null,
                newValues: $payload !== [] ? $payload : null,
                request: $request,
                isSensitive: $isSensitive,
                statusCode: $statusCode,
                targetRef: $targetRef,
                note: $note
            );
        } catch (\Throwable) {
            // Never fail the primary admin response if audit persistence fails.
        }

        return $response;
    }

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    private function redactPayload(array $payload): array
    {
        foreach ($payload as $key => $value) {
            $normalizedKey = strtolower(str_replace(['_', '-'], '', (string) $key));

            if (in_array($normalizedKey, self::REDACTED_KEYS, true)) {
                unset($payload[$key]);

                continue;
            }

            if (is_array($value)) {
                $payload[$key] = $this->redactPayload($value);
            }
        }

        return $payload;
    }

    private function resolveModule(string $routeName, string $path): string
    {
        $segments = explode('.', $routeName);
        if (count($segments) >= 2 && $segments[0] === 'admin') {
            $candidate = str_replace('-', '_', $segments[1]);
            if ($candidate === 'cms') {
                return 'cms';
            }

            return $candidate;
        }

        $pathSegments = explode('/', trim($path, '/'));

        return str_replace('-', '_', (string) ($pathSegments[2] ?? 'admin'));
    }

    private function resolveTargetRef(Request $request, string $module): ?string
    {
        foreach (['id', 'role', 'slug'] as $param) {
            $val = $request->route($param);
            if ($val !== null && $val !== '') {
                return ucfirst($module).': #'.(string) $val;
            }
        }

        return null;
    }

    private function resolveNote(Request $request): ?string
    {
        foreach (['note', 'reason', 'rejectReason', 'reject_reason'] as $key) {
            $value = $request->input($key);
            if (is_string($value) && trim($value) !== '') {
                return mb_substr(trim($value), 0, 1000);
            }
        }

        return null;
    }
}
