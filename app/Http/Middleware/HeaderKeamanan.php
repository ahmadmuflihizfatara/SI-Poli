<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan respons HTTP (WSTG-INFO-01/02 & WSTG-INPV-01/02 F-05):
 * menghapus X-Powered-By, mencegah pengindeksan crawler, serta menambahkan
 * X-Content-Type-Options, X-Frame-Options, Referrer-Policy, dan Content-Security-Policy.
 */
class HeaderKeamanan
{
    private const CSP = "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; frame-ancestors 'self'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->remove('X-Powered-By');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Content-Security-Policy', $this->csp());

        return $response;
    }

    /**
     * Di lokal dengan `npm run dev`, aset dimuat dari dev server Vite (origin lain), jadi origin itu diizinkan.
     */
    private function csp(): string
    {
        if (! app()->isLocal() || ! Vite::isRunningHot()) {
            return self::CSP;
        }

        $asal = trim((string) file_get_contents(Vite::hotFile()));
        $soket = str_replace('http', 'ws', $asal);

        return str_replace(
            ["script-src 'self'", "style-src 'self'", "font-src 'self'", "img-src 'self'"],
            ["script-src 'self' {$asal}", "style-src 'self' {$asal}", "font-src 'self' {$asal}", "img-src 'self' {$asal}"],
            self::CSP,
        )."; connect-src 'self' {$asal} {$soket}";
    }
}
