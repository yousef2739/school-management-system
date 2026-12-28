<?php

namespace App\Http\Middleware;

use App\Support\SchoolAccounts;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        abort_unless($request->user()?->role === $role, 403);

        $version = SchoolAccounts::sessionVersion($request->user());
        if ($version !== null && $request->session()->get('school_account_version') !== $version) {
            if (Auth::viaRemember()) {
                $request->session()->put('school_account_version', $version);
            } else {
                Auth::guard()->logoutCurrentDevice();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return to_route('login');
            }
        }

        return $next($request);
    }
}
