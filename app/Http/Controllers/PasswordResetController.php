<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class PasswordResetController extends Controller
{
    public function showForgotForm()
    {
        return view('bss');
    }

    public function sendOtp(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = trim($data['email']);
        $user = User::where('email', $email)->first();

        if (! $user || $user->status_akun !== 'Aktif') {
            return back()->withErrors([
                'email' => 'Email tidak terdaftar atau akun berstatus Nonaktif.',
            ])->withInput();
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiryMinutes = (int) config('bss.otp_expiry_minutes', 15);

        $otpRecord = DB::transaction(function () use ($user, $otp, $expiryMinutes) {
            PasswordResetOtp::where('user_id', $user->id)
                ->where('is_used', false)
                ->update(['is_used' => true]);

            $record = PasswordResetOtp::create([
                'user_id'       => $user->id,
                'otp_code_hash' => Hash::make($otp),
                'expires_at'    => now()->addMinutes($expiryMinutes),
                'is_used'       => false,
                'created_at'    => now(),
            ]);

            AuditLog::catat(
                $user,
                'Permintaan OTP reset kata sandi',
                'password_reset_otps',
                $record->id,
                null,
                ['email' => $user->email, 'expires_at' => $record->expires_at->toDateTimeString()]
            );

            return $record;
        });

        try {
            Mail::raw(
                "Kode OTP reset kata sandi BSS UINSA Anda adalah: {$otp}\nBerlaku selama {$expiryMinutes} menit dan hanya dapat digunakan satu kali.",
                function ($message) use ($user) {
                    $message->to($user->email)
                        ->subject('Kode OTP Reset Kata Sandi - BSS UINSA');
                }
            );
        } catch (\Throwable $e) {
            return back()->withErrors([
                'email' => 'Gagal mengirim email OTP melalui layanan SMTP. Hubungi Admin untuk reset cadangan.',
            ])->withInput();
        }

        return redirect('/reset-kata-sandi?email=' . urlencode($user->email))
            ->with('success', "Kode OTP telah dikirim ke {$user->email} (berlaku {$expiryMinutes} menit).");
    }

    public function showResetForm()
    {
        return view('bss');
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'otp'      => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $email = trim($data['email']);
        $user = User::where('email', $email)->first();

        if (! $user || $user->status_akun !== 'Aktif') {
            return back()->withErrors([
                'email' => 'Email tidak terdaftar atau akun berstatus Nonaktif.',
            ])->withInput();
        }

        $otpRecord = PasswordResetOtp::where('user_id', $user->id)
            ->where('is_used', false)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otpRecord || ! Hash::check($data['otp'], $otpRecord->otp_code_hash)) {
            return back()->withErrors([
                'otp' => 'Kode OTP salah, sudah digunakan, atau telah kedaluwarsa. Silakan minta ulang OTP.',
            ])->withInput();
        }

        DB::transaction(function () use ($user, $otpRecord, $data) {
            $user->update([
                'password_hash' => Hash::make($data['password']),
            ]);

            $otpRecord->update(['is_used' => true]);

            AuditLog::catat(
                $user,
                'Reset kata sandi mandiri (OTP)',
                'users',
                $user->id,
                null,
                ['email' => $user->email]
            );
        });

        return redirect('/masuk')->with('success', 'Kata sandi berhasil diperbarui. Silakan login menggunakan kata sandi baru.');
    }
}

