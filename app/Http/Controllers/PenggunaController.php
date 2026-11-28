<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\Nasabah;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PenggunaController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_lengkap'      => ['required', 'string', 'max:120'],
            'email'             => ['required', 'email', 'max:120', 'unique:users,email'],
            'role'              => ['required', 'in:nasabah,petugas,bendahara,ketua,admin'],
            'secondary_role'    => ['nullable', 'in:nasabah,petugas,bendahara,ketua,admin'],
            'password'          => ['required', 'string', 'min:8'],
            'no_hp'             => ['nullable', 'string', 'max:25'],
            'nim_nip_identitas' => ['nullable', 'string', 'max:40'],
            'kategori'          => ['nullable', 'in:Mahasiswa,Dosen,Tenaga Kependidikan,Umum'],
            'alamat'            => ['nullable', 'string', 'max:500'],
        ], [
            'email.unique' => 'Email sudah terdaftar di sistem.',
        ]);

        $secondary = ! empty($data['secondary_role']) && $data['secondary_role'] !== $data['role']
            ? $data['secondary_role']
            : null;

        if (User::melanggarPemisahanTugas($data['role'], $secondary)) {
            return back()->withErrors([
                'role' => "Kombinasi peran {$data['role']} + {$secondary} melanggar aturan pemisahan tugas (Segregation of Duties).",
            ])->withInput();
        }

        $user = DB::transaction(function () use ($data, $secondary) {
            $user = User::create([
                'nama_lengkap'   => trim($data['nama_lengkap']),
                'email'          => trim($data['email']),
                'password_hash'  => Hash::make($data['password']),
                'role'           => $data['role'],
                'secondary_role' => $secondary,
                'status_akun'    => 'Aktif',
            ]);

            if ($data['role'] === 'nasabah' || $secondary === 'nasabah') {
                $nasabah = Nasabah::create([
                    'user_id'           => $user->id,
                    'no_rekening'       => Nasabah::generateNoRekening(),
                    'nim_nip_identitas' => $data['nim_nip_identitas'] ?? null,
                    'kategori'          => $data['kategori'] ?? 'Mahasiswa',
                    'no_hp'             => $data['no_hp'] ?? null,
                    'alamat'            => $data['alamat'] ?? null,
                    'tanggal_bergabung' => now()->toDateString(),
                ]);

                BukuTabungan::create([
                    'nasabah_id'               => $nasabah->id,
                    'saldo_fix_total'          => 0,
                    'saldo_tertahan_pencairan' => 0,
                    'saldo_tersedia'           => 0,
                    'updated_at'               => now(),
                ]);
            }

            AuditLog::catat(
                auth()->user(),
                'Buat pengguna baru',
                'users',
                $user->id,
                null,
                ['nama_lengkap' => $user->nama_lengkap, 'email' => $user->email, 'role' => $user->role, 'secondary_role' => $user->secondary_role]
            );

            return $user;
        });

        return back()->with('success', "Akun {$user->nama_lengkap} berhasil dibuat.");
    }

    public function update(Request $request, int $id)
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'nama_lengkap'   => ['required', 'string', 'max:120'],
            'role'           => ['required', 'in:nasabah,petugas,bendahara,ketua,admin'],
            'secondary_role' => ['nullable', 'in:nasabah,petugas,bendahara,ketua,admin'],
            'status_akun'    => ['required', 'in:Aktif,Nonaktif'],
        ]);

        $secondary = ! empty($data['secondary_role']) && $data['secondary_role'] !== $data['role']
            ? $data['secondary_role']
            : null;

        if (User::melanggarPemisahanTugas($data['role'], $secondary)) {
            return back()->withErrors([
                'role' => "Kombinasi peran {$data['role']} + {$secondary} melanggar aturan pemisahan tugas (Segregation of Duties).",
            ])->withInput();
        }

        if ((int) $user->id === (int) auth()->id() && $data['status_akun'] === 'Nonaktif') {
            return back()->withErrors(['status_akun' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        DB::transaction(function () use ($user, $data, $secondary) {
            $before = $user->only(['nama_lengkap', 'role', 'secondary_role', 'status_akun']);

            $user->update([
                'nama_lengkap'   => trim($data['nama_lengkap']),
                'role'           => $data['role'],
                'secondary_role' => $secondary,
                'status_akun'    => $data['status_akun'],
            ]);

            if (($data['role'] === 'nasabah' || $secondary === 'nasabah') && ! $user->nasabah) {
                $nasabah = Nasabah::create([
                    'user_id'           => $user->id,
                    'no_rekening'       => Nasabah::generateNoRekening(),
                    'tanggal_bergabung' => now()->toDateString(),
                ]);

                BukuTabungan::create([
                    'nasabah_id'               => $nasabah->id,
                    'saldo_fix_total'          => 0,
                    'saldo_tertahan_pencairan' => 0,
                    'saldo_tersedia'           => 0,
                    'updated_at'               => now(),
                ]);
            }

            AuditLog::catat(
                auth()->user(),
                'Perbarui pengguna dan peran',
                'users',
                $user->id,
                $before,
                $user->only(['nama_lengkap', 'role', 'secondary_role', 'status_akun'])
            );
        });

        return back()->with('success', "Data pengguna {$user->nama_lengkap} berhasil diperbarui.");
    }

    /**
     * Nonaktifkan akun nasabah/pengguna yang mengundurkan diri tanpa menghapus riwayat (FR-29 / BR-12).
     */
    public function deactivate(Request $request, int $id)
    {
        $user = User::findOrFail($id);

        if ((int) $user->id === (int) auth()->id()) {
            return back()->withErrors(['deactivate' => 'Tidak dapat menonaktifkan akun sendiri.']);
        }

        $alasan = $request->input('alasan', 'Pengunduran diri / penonaktifan oleh Admin');

        DB::transaction(function () use ($user, $alasan) {
            $before = ['status_akun' => $user->status_akun];
            $user->update(['status_akun' => 'Nonaktif']);

            AuditLog::catat(
                auth()->user(),
                'Nonaktifkan akun pengguna',
                'users',
                $user->id,
                $before,
                ['status_akun' => 'Nonaktif'],
                $alasan
            );
        });

        return back()->with('success', "Akun {$user->nama_lengkap} dinonaktifkan. Identitas, buku tabungan, dan riwayat transaksi tetap tersimpan.");
    }

    /**
     * Reset kata sandi cadangan oleh Admin setelah verifikasi identitas langsung (FR-33 / UC-12 S-1).
     */
    public function resetPassword(Request $request, int $id)
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'alasan'   => ['nullable', 'string', 'max:500'],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::findOrFail($id);

        DB::transaction(function () use ($user, $data) {
            $user->update([
                'password_hash' => Hash::make($data['password']),
            ]);

            AuditLog::catat(
                auth()->user(),
                'Reset kata sandi cadangan oleh Admin',
                'users',
                $user->id,
                null,
                ['email' => $user->email],
                $data['alasan'] ?? 'Verifikasi identitas langsung oleh Admin'
            );
        });

        return back()->with('success', "Kata sandi {$user->nama_lengkap} berhasil direset. Kata sandi lama tidak lagi berlaku.");
    }
}
