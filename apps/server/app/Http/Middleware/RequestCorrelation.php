<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RequestCorrelation
{
    /**
     * Handle an incoming request and assign a shared correlation ID to logs and response headers.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $headerId = $request->header('X-Request-ID');
        $correlationId = is_string($headerId) && $headerId !== ''
            ? $headerId
            : (string) Str::uuid();

        Log::shareContext([
            'request_id' => $correlationId,
        ]);

        $response = $next($request);

        $response->headers->set('X-Request-ID', $correlationId);

        return $response;
    }
}
