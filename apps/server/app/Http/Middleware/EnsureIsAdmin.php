<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIsAdmin
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->isSuperAdmin()) {
            if (!$request->expectsJson() && !$request->is('api/*')) {
                \Illuminate\Support\Facades\Auth::logout();
                return redirect()->route('admin.login')->with('error', 'Access restricted to Super Administrators only.');
            }

            return response()->json([
                'success' => false,
                'message' => 'Access denied. Super Administrator privileges required.',
            ], 403);
        }

        if (!$user->is_active) {
            if (!$request->expectsJson() && !$request->is('api/*')) {
                \Illuminate\Support\Facades\Auth::logout();
                return redirect()->route('admin.login')->with('error', 'Administrator account is deactivated.');
            }

            return response()->json([
                'success' => false,
                'message' => 'Administrator account is deactivated.',
            ], 403);
        }

        return $next($request);
    }
}
