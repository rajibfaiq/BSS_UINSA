<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\Nasabah;
use App\Models\PengajuanPencairan;
use App\Models\RiwayatDanaTabungan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PencairanController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'nominal' => ['required', 'numeric', 'gt:0'],
            'metode'  => ['nullable', 'in:Tunai di loket,Transfer'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'nominal.gt' => 'Nominal pencairan harus lebih dari Rp 0.',
        ]);

        $nasabah = Nasabah::where('user_id', auth()->id())->firstOrFail();

        $nominal = round((float) $data['nominal'], 2);

        $error = DB::transaction(function () use ($nasabah, $nominal, $data) {
            $buku = BukuTabungan::where('nasabah_id', $nasabah->id)->lockForUpdate()->firstOrFail();

            if ($nominal > (float) $buku->saldo_tersedia) {
                return 'Nominal pengajuan melebihi Saldo Tersedia (Rp ' . number_format((float) $buku->saldo_tersedia, 2, ',', '.') . ').';
            }

            $pencairan = PengajuanPencairan::create([
                'kode_pengajuan' => PengajuanPencairan::generateKodePengajuan(),
                'nasabah_id'     => $nasabah->id,
                'nominal'        => $nominal,
                'metode'         => $data['metode'] ?? 'Tunai di loket',
                'catatan'        => $data['catatan'] ?? null,
                'status'         => 'Diajukan',
                'created_at'     => now(),
            ]);

            $buku->saldo_tertahan_pencairan = round((float) $buku->saldo_tertahan_pencairan + $nominal, 2);
            $buku->hitungUlangSaldo();

            AuditLog::catat(
                auth()->user(),
                'Ajukan pencairan saldo',
                'pengajuan_pencairan',
                $pencairan->id,
                null,
                $pencairan->toArray()
            );

            return null;
        });

        if ($error) {
            return back()->withErrors(['nominal' => $error])->withInput();
        }

        return back()->with('success', 'Pengajuan pencairan berhasil dikirim dan saldo ditahan sementara.');
    }

    public function approve(int $id)
    {
        $pencairan = PengajuanPencairan::findOrFail($id);

        if ($pencairan->status !== 'Diajukan') {
            return back()->with('error', 'Status pengajuan bukan Diajukan.');
        }

        DB::transaction(function () use ($pencairan) {
            $before = $pencairan->toArray();

            $pencairan->update([
                'status'          => 'Disetujui',
                'kode_verifikasi' => PengajuanPencairan::generateKodeVerifikasi(),
                'diproses_oleh'   => auth()->id(),
                'disetujui_at'    => now(),
            ]);

            AuditLog::catat(
                auth()->user(),
                'Setujui pencairan saldo',
                'pengajuan_pencairan',
                $pencairan->id,
                $before,
                $pencairan->fresh()->toArray()
            );
        });

        return back()->with('success', 'Pengajuan pencairan disetujui. Kode verifikasi serah terima telah diterbitkan untuk nasabah.');
    }

    public function reject(Request $request, int $id)
    {
        $request->validate([
            'alasan' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'alasan.required' => 'Alasan penolakan pencairan wajib diisi.',
        ]);

        $pencairan = PengajuanPencairan::findOrFail($id);

        if ($pencairan->status !== 'Diajukan') {
            return back()->with('error', 'Hanya pengajuan berstatus Diajukan yang dapat ditolak.');
        }

        DB::transaction(function () use ($pencairan, $request) {
            $before = $pencairan->toArray();

            $pencairan->update([
                'status'           => 'Ditolak',
                'alasan_penolakan' => $request->alasan,
                'kode_verifikasi'  => null,
                'diproses_oleh'    => auth()->id(),
            ]);

            $buku = BukuTabungan::where('nasabah_id', $pencairan->nasabah_id)->lockForUpdate()->first();
            if ($buku) {
                $buku->saldo_tertahan_pencairan = max(0, round((float) $buku->saldo_tertahan_pencairan - (float) $pencairan->nominal, 2));
                $buku->hitungUlangSaldo();
            }

            AuditLog::catat(
                auth()->user(),
                'Tolak pencairan saldo',
                'pengajuan_pencairan',
                $pencairan->id,
                $before,
                $pencairan->fresh()->toArray(),
                $request->alasan
            );
        });

        return back()->with('success', 'Pengajuan pencairan ditolak dan nominal dikembalikan ke Saldo Tersedia nasabah.');
    }

    /**
     * Validasi kode verifikasi di Halaman Serah Terima (FR-18).
     * Jika tidak valid atau belum Disetujui, ditolak tanpa menampilkan data nasabah.
     */
    public function cekKode(Request $request)
    {
        $request->validate(['kode_verifikasi' => ['required', 'string']]);
        $kode = trim($request->kode_verifikasi);

        $pencairan = PengajuanPencairan::with('nasabah.user')
            ->where('kode_verifikasi', $kode)
            ->where('status', 'Disetujui')
            ->first();

        if (! $pencairan) {
            return response()->json([
                'valid'   => false,
                'message' => 'Kode verifikasi tidak ditemukan atau pengajuan belum berstatus Disetujui.',
            ], 422);
        }

        return response()->json([
            'valid' => true,
            'data'  => [
                'id'           => $pencairan->id,
                'kode'         => $pencairan->kode_pengajuan ?? ('PC-' . str_pad((string) $pencairan->id, 4, '0', STR_PAD_LEFT)),
                'nama_nasabah' => $pencairan->nasabah?->user?->nama_lengkap,
                'no_rekening'  => $pencairan->nasabah?->no_rekening,
                'nominal'      => (float) $pencairan->nominal,
                'metode'       => $pencairan->metode ?? 'Tunai di loket',
                'disetujui_at' => $pencairan->disetujui_at?->format('d M Y H:i'),
            ],
        ]);
    }

    /**
     * Konfirmasi penyerahan tunai & selesaikan pencairan (FR-19, NFR-13).
     * Bisa dipanggil dari /pencairan/{id}/selesai atau /pencairan/serah-terima (berdasarkan kode saja).
     */
    public function selesai(Request $request, ?int $id = null)
    {
        $request->validate(['kode_verifikasi' => ['required', 'string']]);
        $kode = trim($request->kode_verifikasi);

        $query = PengajuanPencairan::with('nasabah.user')->where('kode_verifikasi', $kode);
        if ($id !== null) {
            $query->where('id', $id);
        }
        $pencairan = $query->first();

        if (! $pencairan || $pencairan->status !== 'Disetujui') {
            return back()->withErrors([
                'kode_verifikasi' => 'Kode verifikasi salah, tidak ditemukan, atau pengajuan belum berstatus Disetujui.',
            ]);
        }

        DB::transaction(function () use ($pencairan) {
            $buku = BukuTabungan::where('nasabah_id', $pencairan->nasabah_id)->lockForUpdate()->firstOrFail();
            $before = $pencairan->toArray();

            $saldoSebelum = (float) $buku->saldo_fix_total;
            $nominal = (float) $pencairan->nominal;

            $buku->saldo_fix_total = max(0, round($saldoSebelum - $nominal, 2));
            $buku->saldo_tertahan_pencairan = max(0, round((float) $buku->saldo_tertahan_pencairan - $nominal, 2));
            $buku->hitungUlangSaldo();

            $pencairan->update([
                'status'        => 'Selesai',
                'diproses_oleh' => auth()->id(),
                'selesai_at'    => now(),
            ]);

            // Catat mutasi Dana Tabungan Nasabah (TIDAK memengaruhi Kas BSS - FR-19 / NFR-09)
            RiwayatDanaTabungan::create([
                'nasabah_id'     => $pencairan->nasabah_id,
                'jenis'          => 'Debet',
                'nominal'        => $nominal,
                'saldo_sebelum'  => $saldoSebelum,
                'saldo_sesudah'  => $buku->saldo_fix_total,
                'keterangan'     => 'Pencairan saldo ' . ($pencairan->kode_pengajuan ?? "PC-{$pencairan->id}"),
                'referensi_tipe' => 'PENCAIRAN',
                'referensi_id'   => $pencairan->id,
                'dibuat_oleh'    => auth()->id(),
                'created_at'     => now(),
            ]);

            DanaTabunganNasabah::sinkronkanTotal();

            AuditLog::catat(
                auth()->user(),
                'Selesai serah terima pencairan',
                'pengajuan_pencairan',
                $pencairan->id,
                $before,
                $pencairan->fresh()->toArray()
            );
        });

        return back()->with('success', 'Serah terima pencairan berhasil diselesaikan. Saldo Fix dan Dana Tabungan Nasabah diperbarui (Kas BSS tidak berubah).');
    }
}
