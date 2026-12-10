<?php

namespace App\Http\Middleware;

use App\Models\AdminAuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuditAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $response;
        }

        try {
            AdminAuditLog::create([
                'user_id' => $request->user()?->id,
                'action' => (string) ($request->route()?->getName() ?? $request->path()),
                'method' => $request->method(),
                'path' => mb_substr($request->path(), 0, 500),
                'status_code' => $response->getStatusCode(),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
                'payload' => $this->sanitize($request->except([
                    '_token',
                    '_method',
                    'proof',
                    'evidence',
                ])),
            ]);
        } catch (Throwable $e) {
            report($e);
        }

        return $response;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function sanitize(array $payload, int $depth = 0): array
    {
        if ($depth > 4) {
            return [];
        }

        foreach ($payload as $key => $value) {
            $lower = strtolower((string) $key);

            if (str_contains($lower, 'password')
                || str_contains($lower, 'token')
                || str_contains($lower, 'secret')
                || str_contains($lower, 'signature')) {
                $payload[$key] = '[redacted]';

                continue;
            }

            if (is_array($value)) {
                $payload[$key] = $this->sanitize($value, $depth + 1);

                continue;
            }

            if ($value instanceof UploadedFile) {
                $payload[$key] = '[file]';
            }
        }

        return $payload;
    }
}
