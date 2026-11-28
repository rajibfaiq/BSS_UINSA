<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PendaftaranNasabah;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            $user = Auth::user();
            return redirect("/portal/{$user->role}/dashboard");
        }
        return view('bss');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $email = trim($credentials['email']);
        $user = User::where('email', $email)->first();

        if (! $user) {
            $pendaftaran = PendaftaranNasabah::where('email', $email)->latest('id')->first();
            if ($pendaftaran && $pendaftaran->status_pendaftaran === 'Menunggu Verifikasi') {
                return back()->withErrors([
                    'email' => 'Pendaftaran Anda masih menunggu verifikasi Bendahara sehingga akun belum aktif.',
                ])->withInput();
            }
            if ($pendaftaran && $pendaftaran->status_pendaftaran === 'Ditolak') {
                return back()->withErrors([
                    'email' => 'Pendaftaran Anda sebelumnya ditolak. Silakan melakukan registrasi ulang pada halaman Daftar.',
                ])->withInput();
            }
            return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])->withInput();
        }

        if ($user->status_akun !== 'Aktif') {
            return back()->withErrors(['email' => 'Akun Anda berstatus Nonaktif. Silakan hubungi Admin.'])->withInput();
        }

        if (! Auth::attempt(['email' => $email, 'password' => $credentials['password']], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])->withInput();
        }

        $request->session()->regenerate();

        AuditLog::catat($user, 'Login ke sistem', 'users', $user->id);

        return redirect("/portal/{$user->role}/dashboard");
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            AuditLog::catat(Auth::user(), 'Logout dari sistem', 'users', Auth::id());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/masuk');
    }
}
