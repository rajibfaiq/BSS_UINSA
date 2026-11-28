<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckRole
{
    /**
     * Handle an incoming request.
     * Usage: middleware('role:nasabah,petugas')
     */
    public function handle(Request $request, Closure $next, string ...$roles): mixed
    {
        $user = $request->user();

        if (! $user) {
            return redirect('/masuk');
        }

        if ($user->status_akun !== 'Aktif') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(403, 'Akun Anda berstatus Nonaktif.');
        }

        if (! empty($roles) && ! $user->hasRole(...$roles)) {
            abort(403, 'Akses ditolak: peran Anda tidak berwenang mengakses halaman atau aksi ini.');
        }

        return $next($request);
    }
}
