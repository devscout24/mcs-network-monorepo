<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIsEngineer
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->isEngineer()) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied. Engineer privileges required.',
            ], 403);
        }

        if (!$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Your engineer account is currently suspended or inactive. Please contact support.',
            ], 403);
        }

        return $next($request);
    }
}
