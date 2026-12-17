<?php

namespace App\Http\Middleware;

use Closure;

/**
 * Selama sesi ditandai must_change_password (login dengan password default), hanya halaman home,
 * ganti password, dan logout yang boleh diakses. Home membuka modal ganti password otomatis.
 */
class ForcePasswordChange
{
    private $allowed = ['home', 'change-password', 'logout'];

    public function handle($request, Closure $next)
    {
        if (!$request->session()->get('must_change_password') || !$request->user()) {
            return $next($request);
        }

        $route = optional($request->route())->getName();
        if (in_array($route, $this->allowed)) {
            return $next($request);
        }

        $msg = 'Demi keamanan, ganti password default Anda terlebih dahulu.';

        return $request->expectsJson()
            ? response()->json(['message' => $msg, 'meta' => ['message' => $msg]], 403)
            : redirect()->route('home');
    }
}
