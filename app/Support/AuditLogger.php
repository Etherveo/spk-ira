<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuditLogger
{
    /**
     * Kunci sensitif yang tidak boleh pernah ditulis ke berkas log.
     *
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'token',
        '_token',
    ];

    /**
     * Catat peristiwa audit penting ke saluran harian `audit`.
     *
     * @param  array<string, mixed>  $context
     */
    public static function log(string $event, Request $request, array $context = []): void
    {
        $sanitized = self::sanitize($context);

        $payload = array_merge([
            'event' => $event,
            'user_id' => $sanitized['user_id'] ?? $request->user()?->id,
            'username' => $sanitized['username'] ?? $request->user()?->username,
            'ip' => $request->ip(),
            'method' => $request->method(),
            'url' => $request->fullUrl(),
        ], $sanitized);

        Log::channel('audit')->info("AUDIT {$event}", $payload);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function sanitize(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                continue;
            }

            $clean[$key] = is_array($value) ? self::sanitize($value) : $value;
        }

        return $clean;
    }
}
