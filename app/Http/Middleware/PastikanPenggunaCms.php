<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pintu masuk seluruh CMS: hanya pengguna ber-peran admin / super-admin.
 * Akun lain (mis. akun token API website, atau peran yang baru dicabut) dikeluarkan dari sesi.
 * Peran dicek ulang setiap request, jadi pencabutan peran langsung berlaku.
 */
class PastikanPenggunaCms
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->peranCms() === null) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Akun ini tidak memiliki akses ke CMS.']);
        }

        return $next($request);
    }
}
