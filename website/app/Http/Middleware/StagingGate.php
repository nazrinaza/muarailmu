<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Laman ujian: berkunci dengan kata laluan dan tidak diindeks. Tidak berbuat apa-apa di luar APP_ENV=staging. */
final class StagingGate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->environment('staging')) {
            return $next($request);
        }

        // Server SecurePay tidak tahu kata laluan ini. Laluannya dilindungi oleh checksum.
        $response = $request->is('securepay/*', 'up') || $this->allowed($request)
            ? $next($request)
            : response('Laman ujian. Kata laluan diperlukan.', 401, ['WWW-Authenticate' => 'Basic realm="Muara Ilmu staging", charset="UTF-8"']);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    private function allowed(Request $request): bool
    {
        $user = (string) config('shop.staging.user');
        $password = (string) config('shop.staging.password');

        // Kata laluan kosong bermaksud tetapan tidak lengkap: kunci, bukan buka.
        return $user !== '' && $password !== ''
            && hash_equals($user, (string) $request->getUser())
            && hash_equals($password, (string) $request->getPassword());
    }
}
