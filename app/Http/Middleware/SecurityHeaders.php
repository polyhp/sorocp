<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Attach defensive HTTP security headers and strict CSP / HSTS policies to every response.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none', false);
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin', false);
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(self), microphone=()', false);

        if (config('soroc.security.csp_enabled', true) && ! $response->headers->has('Content-Security-Policy')) {
            // Serveur de développement Vite : autorisé uniquement en local, lu depuis public/hot
            $vite = $this->viteDevOrigin();
            $viteWs = $vite ? preg_replace('#^http#', 'ws', $vite) : null;

            $script = ["'self'", "'unsafe-inline'", "'unsafe-eval'", 'https://unpkg.com'];
            $style = ["'self'", "'unsafe-inline'", 'https://unpkg.com'];
            $img = ["'self'", 'data:', 'blob:', 'https://*.tile.openstreetmap.org', 'https://unpkg.com'];
            $font = ["'self'", 'data:'];
            $connect = ["'self'"];

            if ($vite) {
                array_push($script, $vite);
                array_push($style, $vite);
                array_push($img, $vite);
                array_push($font, $vite);
                array_push($connect, $vite, $viteWs);
            }

            $csp = implode('; ', [
                "default-src 'self'",
                'script-src '.implode(' ', $script),
                'style-src '.implode(' ', $style),
                'img-src '.implode(' ', $img),
                'font-src '.implode(' ', $font),
                'connect-src '.implode(' ', $connect),
                "frame-ancestors 'self'",
                "base-uri 'self'",
                "form-action 'self'",
            ]);

            $response->headers->set('Content-Security-Policy', $csp, false);
        }

        if (($request->isSecure() || app()->isProduction() || config('soroc.force_https', false))
            && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload', false);
        }

        return $response;
    }

    /**
     * Retourne l'origine du serveur Vite (ex. http://192.168.1.72:5173) uniquement en local.
     * En production, public/hot n'existe pas : la CSP reste stricte.
     */
    private function viteDevOrigin(): ?string
    {
        if (! app()->environment('local')) {
            return null;
        }

        $hot = public_path('hot');

        if (! is_file($hot)) {
            return null;
        }

        $url = rtrim(trim((string) file_get_contents($hot)), '/');

        // Garde-fou : on n'accepte qu'une origine http(s) valide
        return preg_match('#^https?://[\w.\-\[\]:]+$#', $url) === 1 ? $url : null;
    }
}
