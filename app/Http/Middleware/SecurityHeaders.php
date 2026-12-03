<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Append baseline HTTP security headers to all application responses.
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->remove('X-Powered-By');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        $isDev = app()->environment(['local', 'testing']);
        $viteHttp = $isDev ? ' http://localhost:5173 http://127.0.0.1:5173' : '';
        $viteWs = $isDev ? ' ws://localhost:5173 ws://127.0.0.1:5173' : '';

        $imgHttp = $isDev ? ' http:' : '';
        $googlePage = $response->getStatusCode() === 200 && $request->routeIs('auth.google', 'auth.google.link', 'auth.google.delete');
        $googleScript = $googlePage ? ' https://accounts.google.com/gsi/client' : '';
        $googleStyle = $googlePage ? ' https://accounts.google.com/gsi/style' : '';
        $googleEndpoints = $googlePage ? ' https://accounts.google.com/gsi/' : '';

        $cspDirectives = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'{$viteHttp}{$googleScript}",
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net{$viteHttp}{$googleStyle}",
            "font-src 'self' https://fonts.bunny.net data:",
            "img-src 'self' data: https:{$imgHttp}",
            "connect-src 'self'{$viteHttp}{$viteWs}{$googleEndpoints}",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ];

        if ($googlePage) {
            $cspDirectives[] = "frame-src 'self'{$googleEndpoints}";
            $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        }

        $response->headers->set('Content-Security-Policy', implode('; ', $cspDirectives));

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
