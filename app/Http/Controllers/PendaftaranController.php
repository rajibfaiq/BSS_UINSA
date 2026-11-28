<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\Nasabah;
use App\Models\PendaftaranNasabah;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PendaftaranController extends Controller
{
    public function showForm()
    {
        return view('bss');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_lengkap'      => ['required', 'string', 'max:120'],
            'email'             => ['required', 'email', 'max:120'],
            'no_hp'             => ['required', 'string', 'max:25'],
            'nim_nip_identitas' => ['required', 'string', 'max:40'],
            'kategori'          => ['required', 'in:Mahasiswa,Dosen,Tenaga Kependidikan,Umum'],
            'alamat'            => ['required', 'string', 'max:500'],
            'password'          => ['required', 'string', 'min:8', 'confirmed'],
            'metode_pembayaran' => ['nullable', 'in:Transfer,Tunai di loket'],
            'bukti_pembayaran'  => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'password.confirmed'         => 'Konfirmasi kata sandi tidak cocok.',
            'bukti_pembayaran.required'  => 'Bukti pembayaran biaya pendaftaran Rp10.000 wajib diunggah.',
        ]);

        $email = trim($data['email']);

        if (User::where('email', $email)->exists()) {
            return back()->withErrors([
                'email' => 'Email ini sudah terdaftar sebagai akun sistem.',
            ])->withInput();
        }

        if (PendaftaranNasabah::where('email', $email)->where('status_pendaftaran', 'Menunggu Verifikasi')->exists()) {
            return back()->withErrors([
                'email' => 'Pendaftaran dengan email ini sudah dikirim dan sedang menunggu verifikasi Bendahara.',
            ])->withInput();
        }

        $buktiBayarPath = $request->file('bukti_pembayaran')->store('bukti-bayar', 'public');
        $isRegistrasiUlang = PendaftaranNasabah::where('email', $email)->where('status_pendaftaran', 'Ditolak')->exists();

        PendaftaranNasabah::create([
            'nama_lengkap'       => $data['nama_lengkap'],
            'email'              => $email,
            'no_hp'              => $data['no_hp'],
            'nim_nip_identitas'  => $data['nim_nip_identitas'],
            'kategori'           => $data['kategori'],
            'alamat'             => $data['alamat'],
            'password_hash'      => Hash::make($data['password']),
            'metode_pembayaran'  => $data['metode_pembayaran'] ?? 'Transfer',
            'bukti_bayar_path'   => $buktiBayarPath,
            'status_pendaftaran' => 'Menunggu Verifikasi',
            'created_at'         => now(),
        ]);

        $pesan = $isRegistrasiUlang
            ? 'Registrasi ulang berhasil dikirim dengan bukti pembayaran baru. Menunggu verifikasi Bendahara.'
            : 'Pendaftaran berhasil dikirim. Menunggu verifikasi dari Bendahara.';

        return redirect('/daftar')->with('success', $pesan);
    }

    public function cekStatus(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        $pendaftaran = PendaftaranNasabah::where('email', trim($request->email))
            ->latest('id')
            ->first();

        if (! $pendaftaran) {
            return back()->withErrors(['cek_email' => 'Data pendaftaran dengan email tersebut tidak ditemukan.']);
        }

        return back()->with('status_pendaftaran_info', [
            'nama_lengkap' => $pendaftaran->nama_lengkap,
            'email'        => $pendaftaran->email,
            'status'       => $pendaftaran->status_pendaftaran,
            'alasan'       => $pendaftaran->alasan_penolakan,
        ]);
    }

    public function verify(int $id)
    {
        $pendaftaran = PendaftaranNasabah::findOrFail($id);

        if ($pendaftaran->status_pendaftaran !== 'Menunggu Verifikasi') {
            return back()->with('error', 'Status pendaftaran bukan Menunggu Verifikasi.');
        }

        if (User::where('email', $pendaftaran->email)->exists()) {
            return back()->with('error', 'Akun pengguna dengan email tersebut sudah terdaftar.');
        }

        $noRekening = DB::transaction(function () use ($pendaftaran) {
            $user = User::create([
                'nama_lengkap'  => $pendaftaran->nama_lengkap,
                'email'         => $pendaftaran->email,
                'password_hash' => $pendaftaran->password_hash,
                'role'          => 'nasabah',
                'status_akun'   => 'Aktif',
            ]);

            $nasabah = Nasabah::create([
                'user_id'           => $user->id,
                'no_rekening'       => Nasabah::generateNoRekening(),
                'nim_nip_identitas' => $pendaftaran->nim_nip_identitas,
                'kategori'          => $pendaftaran->kategori ?? 'Mahasiswa',
                'no_hp'             => $pendaftaran->no_hp,
                'alamat'            => $pendaftaran->alamat,
                'tanggal_bergabung' => now()->toDateString(),
            ]);

            BukuTabungan::create([
                'nasabah_id'               => $nasabah->id,
                'saldo_fix_total'          => 0,
                'saldo_tertahan_pencairan' => 0,
                'saldo_tersedia'           => 0,
                'updated_at'               => now(),
            ]);

            $pendaftaran->update([
                'status_pendaftaran' => 'Aktif',
                'diverifikasi_oleh'  => auth()->id(),
                'diverifikasi_at'    => now(),
            ]);

            AuditLog::catat(
                auth()->user(),
                'Verifikasi pendaftaran nasabah',
                'pendaftaran_nasabah',
                $pendaftaran->id,
                ['status' => 'Menunggu Verifikasi'],
                ['status' => 'Aktif', 'no_rekening' => $nasabah->no_rekening, 'user_id' => $user->id]
            );

            return $nasabah->no_rekening;
        });

        return back()->with('success', "Pendaftaran {$pendaftaran->nama_lengkap} diverifikasi. Akun aktif dengan No. Rekening {$noRekening}.");
    }

    public function reject(Request $request, int $id)
    {
        $request->validate(['alasan' => ['nullable', 'string', 'max:500']]);

        $pendaftaran = PendaftaranNasabah::findOrFail($id);

        if ($pendaftaran->status_pendaftaran !== 'Menunggu Verifikasi') {
            return back()->with('error', 'Status pendaftaran bukan Menunggu Verifikasi.');
        }

        DB::transaction(function () use ($pendaftaran, $request) {
            $before = ['status_pendaftaran' => $pendaftaran->status_pendaftaran];

            $pendaftaran->update([
                'status_pendaftaran' => 'Ditolak',
                'alasan_penolakan'   => $request->alasan ?: 'Bukti pembayaran atau data tidak valid.',
                'diverifikasi_oleh'  => auth()->id(),
                'diverifikasi_at'    => now(),
            ]);

            AuditLog::catat(
                auth()->user(),
                'Tolak pendaftaran nasabah',
                'pendaftaran_nasabah',
                $pendaftaran->id,
                $before,
                ['status_pendaftaran' => 'Ditolak'],
                $pendaftaran->alasan_penolakan
            );
        });

        return back()->with('success', 'Pendaftaran ditolak. Calon nasabah dapat melakukan registrasi ulang.');
    }
}
