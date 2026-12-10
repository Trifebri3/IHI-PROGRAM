<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();
        $request->session()->put('_last_activity_at', now()->timestamp);
        $request->session()->put('_session_ua_hash', sha1((string) $request->userAgent()));

        $intended = (string) $request->session()->get('url.intended', '');
        if ($intended !== '' && \Illuminate\Support\Str::contains($intended, ['/notifications', '/session/', '/api/', '/livewire/'])) {
            $request->session()->forget('url.intended');
        }

        if ($user = Auth::user()) {
            \App\Services\ForumSyncService::syncUser($user);
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
