<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\KasBss;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KasController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal_transaksi' => ['required', 'date'],
            'jenis_arus'        => ['required', 'in:Pemasukan,Pengeluaran'],
            'kategori_kas'      => ['required', 'string', 'max:30'],
            'keterangan'        => ['required', 'string', 'max:500'],
            'nominal'           => ['required', 'numeric', 'gt:0'],
            'referensi_tipe'    => ['nullable', 'string', 'max:40'],
            'referensi_id'      => ['nullable', 'integer'],
        ], [
            'nominal.gt' => 'Nominal transaksi kas harus lebih dari Rp 0.',
        ]);

        // NFR-09: Hak tabungan / pencairan nasabah dilarang masuk Kas BSS
        $kategoriLower = strtolower($data['kategori_kas']);
        if (str_contains($kategoriLower, 'tabungan') || str_contains($kategoriLower, 'pencairan nasabah')) {
            return back()->withErrors([
                'kategori_kas' => 'Dana Tabungan Nasabah dan pencairannya dikelola terpisah dan tidak boleh dicatat ke Kas BSS.',
            ])->withInput();
        }

        DB::transaction(function () use ($data) {
            $kas = KasBss::create([
                'tanggal_transaksi' => $data['tanggal_transaksi'],
                'jenis_arus'        => $data['jenis_arus'],
                'kategori_kas'      => $data['kategori_kas'],
                'nominal'           => round((float) $data['nominal'], 2),
                'saldo_berjalan'    => 0,
                'keterangan'        => $data['keterangan'],
                'referensi_tipe'    => $data['referensi_tipe'] ?? 'MANUAL',
                'referensi_id'      => $data['referensi_id'] ?? null,
                'is_locked'         => false,
                'dicatat_oleh'      => auth()->id(),
                'created_at'        => now(),
            ]);

            KasBss::hitungUlangSaldoBerjalan();

            AuditLog::catat(
                auth()->user(),
                'Tambah transaksi Kas BSS',
                'kas_bss',
                $kas->id,
                null,
                $kas->fresh()->toArray()
            );
        });

        return back()->with('success', 'Transaksi Kas BSS berhasil dicatat dan saldo kas dihitung ulang.');
    }

    public function update(Request $request, int $id)
    {
        $kas = KasBss::findOrFail($id);

        if ($kas->is_locked) {
            return back()->withErrors([
                'kas' => 'Transaksi kas terkunci (mis. margin periode Final) tidak dapat diubah langsung. Gunakan transaksi penyesuaian beraudit.',
            ]);
        }

        $data = $request->validate([
            'tanggal_transaksi' => ['required', 'date'],
            'jenis_arus'        => ['required', 'in:Pemasukan,Pengeluaran'],
            'kategori_kas'      => ['required', 'string', 'max:30'],
            'keterangan'        => ['required', 'string', 'max:500'],
            'nominal'           => ['required', 'numeric', 'gt:0'],
            'alasan'            => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'alasan.required' => 'Alasan perubahan transaksi kas wajib diisi untuk jejak audit.',
        ]);

        DB::transaction(function () use ($kas, $data) {
            $before = $kas->toArray();

            $kas->update([
                'tanggal_transaksi' => $data['tanggal_transaksi'],
                'jenis_arus'        => $data['jenis_arus'],
                'kategori_kas'      => $data['kategori_kas'],
                'keterangan'        => $data['keterangan'],
                'nominal'           => round((float) $data['nominal'], 2),
            ]);

            KasBss::hitungUlangSaldoBerjalan();

            AuditLog::catat(
                auth()->user(),
                'Ubah transaksi Kas BSS',
                'kas_bss',
                $kas->id,
                $before,
                $kas->fresh()->toArray(),
                $data['alasan']
            );
        });

        return back()->with('success', 'Transaksi Kas BSS berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id)
    {
        $kas = KasBss::findOrFail($id);

        if ($kas->is_locked) {
            return back()->withErrors([
                'kas' => 'Transaksi kas terkunci (mis. margin periode Final) tidak dapat dihapus langsung. Gunakan transaksi penyesuaian beraudit.',
            ]);
        }

        $alasan = $request->input('alasan', 'Hapus transaksi kas manual non-terkunci');

        DB::transaction(function () use ($kas, $alasan) {
            $before = $kas->toArray();
            $id = $kas->id;

            $kas->delete();
            KasBss::hitungUlangSaldoBerjalan();

            AuditLog::catat(
                auth()->user(),
                'Hapus transaksi Kas BSS',
                'kas_bss',
                $id,
                $before,
                null,
                $alasan
            );
        });

        return back()->with('success', 'Transaksi Kas BSS berhasil dihapus.');
    }

    /**
     * Transaksi penyesuaian beraudit untuk mengoreksi transaksi kas yang sudah terkunci (FR-24).
     */
    public function penyesuaian(Request $request, int $id)
    {
        $kasAsal = KasBss::findOrFail($id);

        $data = $request->validate([
            'tanggal_transaksi' => ['required', 'date'],
            'jenis_arus'        => ['required', 'in:Pemasukan,Pengeluaran'],
            'nominal'           => ['required', 'numeric', 'gt:0'],
            'alasan'            => ['required', 'string', 'min:5', 'max:500'],
        ]);

        DB::transaction(function () use ($kasAsal, $data) {
            $adj = KasBss::create([
                'tanggal_transaksi' => $data['tanggal_transaksi'],
                'jenis_arus'        => $data['jenis_arus'],
                'kategori_kas'      => 'Penyesuaian Beraudit',
                'nominal'           => round((float) $data['nominal'], 2),
                'saldo_berjalan'    => 0,
                'keterangan'        => "Penyesuaian atas transaksi Kas #{$kasAsal->id} ({$kasAsal->keterangan}): {$data['alasan']}",
                'referensi_tipe'    => 'PENYESUAIAN_KAS',
                'referensi_id'      => $kasAsal->id,
                'is_locked'         => true,
                'dicatat_oleh'      => auth()->id(),
                'created_at'        => now(),
            ]);

            KasBss::hitungUlangSaldoBerjalan();

            AuditLog::catat(
                auth()->user(),
                'Penyesuaian beraudit Kas BSS',
                'kas_bss',
                $adj->id,
                ['kas_asal_id' => $kasAsal->id, 'nominal_asal' => $kasAsal->nominal],
                $adj->fresh()->toArray(),
                $data['alasan']
            );
        });

        return back()->with('success', 'Transaksi penyesuaian beraudit berhasil dicatat ke Kas BSS.');
    }
}
