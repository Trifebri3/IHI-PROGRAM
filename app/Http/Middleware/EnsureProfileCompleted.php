<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\BiodataField;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class EnsureProfileCompleted
{
public function handle(Request $request, Closure $next): Response
{
    $user = auth()->user();

    // 1. Bypass untuk Admin
    if ($user->hasRole(['Super Admin', 'Admin Program'])) {
        return $next($request);
    }

    // 2. BYPASS UNTUK HALAMAN BIODATA (Penting untuk menghindari redirect loop!)
    if ($request->routeIs('biodata.create') || $request->routeIs('biodata.store')) {
        return $next($request);
    }

    // 3. Logic Cek Biodata (di-cache agar nol query berulang di setiap perpindahan halaman)
    $cacheKey = "user_biodata_ok_{$user->id}";
    if (Cache::get($cacheKey) === true) {
        return $next($request);
    }

    $requiredFieldIds = Cache::remember('required_biodata_field_ids', 300, fn () =>
        BiodataField::where('is_required', true)->pluck('id')->all()
    );

    if (empty($requiredFieldIds)) {
        Cache::put($cacheKey, true, 300);
        return $next($request);
    }

    $userFilledCount = DB::table('user_biodata_values')
        ->where('user_id', $user->id)
        ->whereIn('biodata_field_id', $requiredFieldIds)
        ->count();

    if ($userFilledCount < count($requiredFieldIds)) {
        return redirect()->route('biodata.create')
                         ->with('error', 'Anda WAJIB melengkapi biodata dan mengunggah dokumen sebelum melanjutkan!');
    }

    Cache::put($cacheKey, true, 300);

    return $next($request);
}
}
