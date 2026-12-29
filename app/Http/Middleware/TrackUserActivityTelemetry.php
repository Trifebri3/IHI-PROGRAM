<?php

namespace App\Http\Middleware;

use App\Models\UserActivityEvent;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackUserActivityTelemetry
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if (!$request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
                return $response;
            }

            if ($response->getStatusCode() >= 400) {
                return $response;
            }

            $path = '/' . ltrim($request->path(), '/');
            if ($request->is('livewire*', 'notifications*', 'session*', 'up', 'build/*', 'storage/*', 'images/*', 'favicon*')) {
                return $response;
            }

            $hasTable = Cache::remember('schema_has_user_activity_events', 3600, fn () => Schema::hasTable('user_activity_events'));
            if (!$hasTable) {
                return $response;
            }

            $route = $request->route();
            $routeName = $route?->getName();
            $programId = $this->resolveNumericParam($route?->parameter('program') ?? $route?->parameter('programId'));
            $eventId = $this->resolveNumericParam($route?->parameter('event'));

            if (!$programId && preg_match('#/(?:programs|program)/(\d+)#', $path, $m)) {
                $programId = (int) $m[1];
            }

            $payload = [
                'user_id' => auth()->id(),
                'session_id' => $request->hasSession() ? substr($request->session()->getId(), 0, 80) : null,
                'event_type' => $programId ? 'program_view' : ($eventId ? 'event_view' : 'page_view'),
                'feature_key' => $this->resolveFeatureKey($routeName, $path),
                'route_name' => $routeName ? Str::limit($routeName, 120, '') : null,
                'path' => Str::limit($path, 255, ''),
                'program_id' => $programId,
                'event_id' => $eventId,
                'device_type' => $this->detectDevice($request->userAgent()),
                'metadata' => [
                    'method' => $request->method(),
                    'referer' => Str::limit((string) $request->headers->get('referer', ''), 180, ''),
                ],
                'created_at' => now(),
            ];

            dispatch(static function () use ($payload) {
                try {
                    UserActivityEvent::create($payload);
                } catch (\Throwable $e) {
                    // Never disrupt user navigation if telemetry fails
                }
            })->afterResponse();
        } catch (\Throwable $e) {
            // Never disrupt user navigation if telemetry fails
        }

        return $response;
    }

    private function resolveNumericParam(mixed $param): ?int
    {
        if (is_numeric($param)) {
            return (int) $param;
        }
        if (is_object($param) && isset($param->id) && is_numeric($param->id)) {
            return (int) $param->id;
        }
        return null;
    }

    private function resolveFeatureKey(?string $routeName, string $path): string
    {
        if ($routeName) {
            return match (true) {
                str_contains($routeName, 'program.apply') => 'Buka Form Pendaftaran Program',
                str_contains($routeName, 'biodata') => 'Isi Form Biodata Program',
                str_contains($routeName, 'stage') => 'Isi Formulir Tahap Seleksi',
                str_contains($routeName, 'program.stats') => 'Lihat Statistik & Info Program',
                str_contains($routeName, 'peserta.dashboard') => 'Dashboard Peserta Program',
                str_contains($routeName, 'piagam') || str_contains($routeName, 'certificate') => 'Akses Piagam & Sertifikat',
                str_contains($routeName, 'events.show') => 'Lihat Detail Event',
                str_contains($routeName, 'events.catalog') => 'Katalog Event & Tiket',
                str_contains($routeName, 'alumni') => 'Portal Alumni',
                str_contains($routeName, 'adminprogram.programs.workspace') => 'Workspace Admin Program',
                str_contains($routeName, 'superadmin.analytics') => 'Engine Analitik Data',
                $routeName === 'home' || $path === '/' => 'Beranda Portal Program',
                default => Str::limit($routeName, 100, ''),
            };
        }

        return Str::limit($path, 100, '');
    }

    private function detectDevice(?string $ua): string
    {
        $uaLower = Str::lower((string) $ua);
        if (str_contains($uaLower, 'ipad') || str_contains($uaLower, 'tablet')) {
            return 'tablet';
        }
        if (str_contains($uaLower, 'mobile') || str_contains($uaLower, 'android') || str_contains($uaLower, 'iphone')) {
            return 'mobile';
        }
        return 'desktop';
    }
}
