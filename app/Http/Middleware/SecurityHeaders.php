<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    /**
     * Attach standard HTTP security headers to every outgoing response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (method_exists($response, 'headers') || isset($response->headers)) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
            $response->headers->set('X-Content-Type-Options', 'nosniff', false);
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
            $response->headers->set('Permissions-Policy', 'geolocation=(self), microphone=(), camera=(), payment=()', false);
            $response->headers->set('X-XSS-Protection', '1; mode=block', false);
        }

        return $response;
    }
}
