<?php

namespace App\Http\Resources\V1\Admin;

use App\Helpers\MediaUrl;
use App\Models\AuditLog;
use App\Services\V1\Admin\AdminAuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AuditLog
 */
class AdminAuditLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $moduleLabel = __('admin/audit_logs.modules.'.$this->module);
        if ($moduleLabel === 'admin/audit_logs.modules.'.$this->module) {
            $moduleLabel = $this->module;
        }

        $statusCode = (int) ($this->status_code ?? 200);
        $actorRole = null;
        if ($this->relationLoaded('user') && $this->user) {
            $actorRole = $this->user->getRoleNames()->first();
        }

        return [
            'id' => (int) $this->id,
            'logCode' => '#LOG-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT),
            'module' => $this->module,
            'moduleLabel' => $moduleLabel,
            'action' => $this->action,
            'actionLabel' => AdminAuditLogService::resolveActionLabel((string) $this->action, $statusCode),
            'description' => $this->description,
            'note' => $this->note,
            'isSensitive' => (bool) $this->is_sensitive,
            'statusCode' => $statusCode,
            'actor' => $this->whenLoaded('user', function () use ($actorRole): ?array {
                if (! $this->user) {
                    return null;
                }

                return [
                    'id' => (int) $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                    'avatar' => MediaUrl::from($this->user->avatar),
                    'role' => $actorRole,
                ];
            }),
            'auditable' => $this->auditable_type ? [
                'type' => class_basename($this->auditable_type),
                'id' => $this->auditable_id ? (int) $this->auditable_id : null,
            ] : null,
            'targetRef' => $this->target_ref,
            'oldValues' => $this->old_values,
            'newValues' => $this->new_values,
            'ipAddress' => $this->ip_address,
            'clientPlatform' => self::detectClientPlatform($this->user_agent),
            'userAgent' => $this->user_agent,
            'signatureHash' => $this->signature_hash,
            'relativeTime' => $this->created_at?->diffForHumans(),
            'createdAt' => $this->created_at?->toIso8601String(),
            'createdAtFormatted' => $this->created_at?->format('h:i:s A'),
            'createdDateFormatted' => $this->created_at?->format('Y-m-d'),
        ];
    }

    private static function detectClientPlatform(?string $userAgent): string
    {
        if (! $userAgent) {
            return 'System';
        }

        if (stripos($userAgent, 'Postman') !== false) {
            return 'Postman';
        }
        if (stripos($userAgent, 'Macintosh') !== false || stripos($userAgent, 'Mac OS') !== false) {
            return 'macOS';
        }
        if (stripos($userAgent, 'Windows') !== false) {
            return 'Windows';
        }
        if (stripos($userAgent, 'iPhone') !== false || stripos($userAgent, 'iPad') !== false) {
            return 'iOS';
        }
        if (stripos($userAgent, 'Android') !== false) {
            return 'Android';
        }
        if (stripos($userAgent, 'Linux') !== false) {
            return 'Linux';
        }

        return 'Web';
    }
}
