<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ActivityLogService
{
    /**
     * Keywords of sensitive fields that must never be persisted in logs.
     */
    protected const SENSITIVE_FRAGMENTS = [
        'password',
        'token',
        'secret',
        'app_key',
        'api_key',
        'session',
        'credential',
    ];

    /**
     * Record an audit activity entry safely without breaking business flows.
     */
    public function log(
        string $action,
        string $description,
        ?Model $subject = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null
    ): ?ActivityLog {
        try {
            $resolvedActor = $actor ?? Auth::user();
            $request = app()->bound('request') ? request() : null;

            $sanitizedOld = $this->sanitizeValues($oldValues);
            $sanitizedNew = $this->sanitizeValues($newValues);

            return ActivityLog::create([
                'user_id' => $resolvedActor?->id,
                'user_name' => $resolvedActor?->name,
                'user_role' => $resolvedActor?->role,
                'action' => trim($action),
                'description' => trim(strip_tags($description)),
                'subject_type' => $subject ? get_class($subject) : null,
                'subject_id' => $subject?->getKey(),
                'old_values' => empty($sanitizedOld) ? null : $sanitizedOld,
                'new_values' => empty($sanitizedNew) ? null : $sanitizedNew,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent() ? Str::limit((string) $request->userAgent(), 500, '') : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }

    /**
     * Filter sensitive keys recursively and normalize scalar values.
     */
    public function sanitizeValues(?array $values): ?array
    {
        if (empty($values)) {
            return null;
        }

        $clean = [];
        foreach ($values as $key => $value) {
            $keyString = (string) $key;

            if ($this->isSensitiveKey($keyString)) {
                continue;
            }

            if (is_array($value)) {
                $nested = $this->sanitizeValues($value);
                if (!empty($nested)) {
                    $clean[$key] = $nested;
                }
            } elseif (is_string($value)) {
                $clean[$key] = Str::limit(strip_tags($value), 1000, '...');
            } elseif (is_bool($value) || is_int($value) || is_float($value) || is_null($value)) {
                $clean[$key] = $value;
            } else {
                $clean[$key] = (string) $value;
            }
        }

        return empty($clean) ? null : $clean;
    }

    protected function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);

        foreach (self::SENSITIVE_FRAGMENTS as $fragment) {
            if (str_contains($normalized, $fragment)) {
                return true;
            }
        }

        return false;
    }
}
