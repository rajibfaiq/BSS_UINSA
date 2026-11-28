<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\KasBss;
use App\Models\PeriodePengepulan;
use App\Models\PeriodeTarifSandi;
use App\Models\RiwayatDanaTabungan;
use App\Models\SetoranSampah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PeriodeController extends Controller
{
    /**
     * Bendahara memeriksa data periode & memasukkan informasi nota hasil penjualan (UC-04 Flow 5).
     */
    public function inputNota(Request $request, int $id)
    {
        $data = $request->validate([
            'total_nota'       => ['required', 'numeric', 'min:0'],
            'total_selisih_kg' => ['nullable', 'numeric'],
            'catatan_nota'     => ['nullable', 'string', 'max:500'],
            'bukti_nota'       => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $periode = PeriodePengepulan::findOrFail($id);

        if ($periode->isFinal()) {
            return back()->with('error', 'Periode sudah berstatus Final dan tidak dapat diubah.');
        }

        if ($periode->status === 'Berjalan') {
            return back()->with('error', 'Periode masih Berjalan (< 1.000 kg) dan belum terbentuk.');
        }

        DB::transaction(function () use ($request, $data, $periode) {
            $before = $periode->toArray();
            $buktiPath = $periode->bukti_nota_path;
            if ($request->hasFile('bukti_nota')) {
                $buktiPath = $request->file('bukti_nota')->store('bukti-nota', 'public');
            }

            $periode->update([
                'total_nota'       => round((float) $data['total_nota'], 2),
                'total_selisih_kg' => isset($data['total_selisih_kg']) ? round((float) $data['total_selisih_kg'], 3) : null,
                'catatan_nota'     => $data['catatan_nota'] ?? null,
                'bukti_nota_path'  => $buktiPath,
                'nota_diinput_oleh'=> auth()->id(),
                'nota_diinput_at'  => now(),
                'status'           => 'Diajukan',
            ]);

            AuditLog::catat(
                auth()->user(),
                'Input nota hasil penjualan periode',
                'periode_pengepulan',
                $periode->id,
                $before,
                $periode->fresh()->toArray()
            );
        });

        return back()->with('success', "Informasi nota periode {$periode->kode_periode} berhasil disimpan.");
    }

    /**
     * Ketua BSS mengisi atau mengubah tarif margin per kg per sandi (FR-13).
     */
    public function updateTarif(Request $request, int $id)
    {
        $data = $request->validate([
            'tarifs'            => ['required', 'array', 'min:1'],
            'tarifs.*.tarif_id' => ['required', 'exists:periode_tarif_sandi,id'],
            'tarifs.*.nilai'    => ['required', 'numeric', 'min:0'],
        ], [
            'tarifs.*.nilai.min' => 'Tarif margin tidak boleh bernilai negatif.',
        ]);

        $periode = PeriodePengepulan::findOrFail($id);

        if ($periode->isFinal()) {
            return back()->withErrors(['tarif' => 'Periode sudah Final, tarif margin tidak dapat diubah.']);
        }

        if ($periode->status === 'Berjalan') {
            return back()->withErrors(['tarif' => 'Periode belum terbentuk (>= 1.000 kg).']);
        }

        // Validasi semua nilai terhadap harga acuan periode sebelum menyimpan
        foreach ($data['tarifs'] as $item) {
            $tarif = PeriodeTarifSandi::with('sandi')->findOrFail($item['tarif_id']);
            if ((int) $tarif->periode_id !== (int) $periode->id) {
                abort(403, 'Tarif tidak termasuk dalam periode ini.');
            }
            $nilai = round((float) $item['nilai'], 2);
            if ($nilai < 0) {
                return back()->withErrors(['tarif' => 'Tarif margin tidak boleh negatif.'])->withInput();
            }
            if ($nilai > (float) $tarif->harga_acuan_periode) {
                $kode = $tarif->sandi?->kode ?? $tarif->sandi_id;
                return back()->withErrors([
                    'tarif' => "Tarif margin untuk sandi {$kode} (Rp " . number_format($nilai, 0, ',', '.') . ") tidak boleh melebihi harga acuan (Rp " . number_format((float) $tarif->harga_acuan_periode, 0, ',', '.') . ").",
                ])->withInput();
            }
        }

        DB::transaction(function () use ($data, $periode) {
            $before = $periode->tarifSandis()->get()->toArray();

            foreach ($data['tarifs'] as $item) {
                $tarif = PeriodeTarifSandi::findOrFail($item['tarif_id']);
                $tarif->tarif_margin_per_kg = round((float) $item['nilai'], 2);
                $tarif->hitungHargaFix();
            }

            AuditLog::catat(
                auth()->user(),
                'Simpan tarif margin per sandi',
                'periode_tarif_sandi',
                $periode->id,
                $before,
                $periode->tarifSandis()->get()->toArray()
            );
        });

        return back()->with('success', "Tarif margin periode {$periode->kode_periode} berhasil disimpan.");
    }

    /**
     * Finalisasi periode oleh Ketua BSS (FR-14, FR-15, FR-36, NFR-13).
     * Atomik: mengunci periode, menghitung Harga Fix & nilai_fix, memperbarui Saldo Fix nasabah,
     * menambahkan Dana Tabungan Nasabah, dan mencatat margin ke Kas BSS secara terpisah.
     */
    public function finalisasi(int $id)
    {
        $periode = PeriodePengepulan::with(['tarifSandis.sandi', 'setorans'])->findOrFail($id);

        if ($periode->isFinal()) {
            return back()->withErrors(['finalisasi' => 'Periode sudah berstatus Final.']);
        }

        if ($periode->status === 'Berjalan') {
            return back()->withErrors(['finalisasi' => 'Periode masih Berjalan (< 1.000 kg) dan belum dapat difinalisasi.']);
        }

        if (! $periode->semuaTarifValid()) {
            return back()->withErrors([
                'finalisasi' => 'Finalisasi ditolak: pastikan seluruh tarif margin per sandi sudah diisi, tidak negatif, dan tidak melebihi harga acuan.',
            ]);
        }

        DB::transaction(function () use ($periode) {
            $beforeStatus = $periode->status;
            $tarifMap = $periode->tarifSandis->keyBy('sandi_id');

            // Pastikan harga_fix_per_kg terhitung untuk semua baris
            foreach ($tarifMap as $tarif) {
                $tarif->hitungHargaFix();
            }

            $totalNilaiKotor = 0.0;
            $totalHakNasabah = 0.0;
            $totalMarginBss = 0.0;

            $setoransValid = $periode->setorans()
                ->whereIn('status', ['Terkunci', 'Tercatat'])
                ->lockForUpdate()
                ->get();

            foreach ($setoransValid as $setoran) {
                $tarif = $tarifMap->get($setoran->sandi_id);
                if (! $tarif) {
                    continue;
                }

                $berat = (float) $setoran->berat_kg;
                $hargaAcuan = (float) $tarif->harga_acuan_periode;
                $marginPerKg = (float) $tarif->tarif_margin_per_kg;
                $hargaFix = round($hargaAcuan - $marginPerKg, 2);

                $nilaiKotor = round($berat * $hargaAcuan, 2);
                $nilaiFix = round($berat * $hargaFix, 2);
                $margin = round($berat * $marginPerKg, 2);

                $setoran->update([
                    'harga_fix_snapshot' => $hargaFix,
                    'nilai_fix'          => $nilaiFix,
                    'status'             => 'Sudah Dikepulkan',
                ]);

                $buku = BukuTabungan::where('nasabah_id', $setoran->nasabah_id)->lockForUpdate()->first();
                if (! $buku) {
                    $buku = BukuTabungan::create([
                        'nasabah_id'               => $setoran->nasabah_id,
                        'saldo_fix_total'          => 0,
                        'saldo_tertahan_pencairan' => 0,
                        'saldo_tersedia'           => 0,
                        'updated_at'               => now(),
                    ]);
                }

                $saldoSebelum = (float) $buku->saldo_fix_total;
                $buku->saldo_fix_total = round($saldoSebelum + $nilaiFix, 2);
                $buku->hitungUlangSaldo();

                RiwayatDanaTabungan::create([
                    'nasabah_id'     => $setoran->nasabah_id,
                    'jenis'          => 'Kredit',
                    'nominal'        => $nilaiFix,
                    'saldo_sebelum'  => $saldoSebelum,
                    'saldo_sesudah'  => $buku->saldo_fix_total,
                    'keterangan'     => "Finalisasi periode {$periode->kode_periode} ({$setoran->kode_nota})",
                    'referensi_tipe' => 'PERIODE',
                    'referensi_id'   => $periode->id,
                    'dibuat_oleh'    => auth()->id(),
                    'created_at'     => now(),
                ]);

                $totalNilaiKotor = round($totalNilaiKotor + $nilaiKotor, 2);
                $totalHakNasabah = round($totalHakNasabah + $nilaiFix, 2);
                $totalMarginBss = round($totalMarginBss + $margin, 2);
            }

            // Catat total margin ke Kas BSS secara terpisah (FR-15 / NFR-09)
            if ($totalMarginBss > 0) {
                KasBss::create([
                    'tanggal_transaksi' => now()->toDateString(),
                    'jenis_arus'        => 'Pemasukan',
                    'kategori_kas'      => 'Margin Periode',
                    'nominal'           => $totalMarginBss,
                    'saldo_berjalan'    => 0,
                    'keterangan'        => "Margin periode {$periode->kode_periode}",
                    'referensi_tipe'    => 'PERIODE',
                    'referensi_id'      => $periode->id,
                    'is_locked'         => true,
                    'dicatat_oleh'      => auth()->id(),
                    'created_at'        => now(),
                ]);
                KasBss::hitungUlangSaldoBerjalan();
            }

            // Sinkronkan total Dana Tabungan Nasabah (terpisah dari Kas BSS)
            DanaTabunganNasabah::sinkronkanTotal();

            $periode->update([
                'status'            => 'Final',
                'tanggal_final'     => now(),
                'difinalisasi_oleh' => auth()->id(),
                'total_nilai_kotor' => $totalNilaiKotor,
                'total_hak_nasabah' => $totalHakNasabah,
                'total_margin_bss'  => $totalMarginBss,
            ]);

            AuditLog::catat(
                auth()->user(),
                'Finalisasi periode pengepulan',
                'periode_pengepulan',
                $periode->id,
                ['status' => $beforeStatus],
                [
                    'status'            => 'Final',
                    'total_hak_nasabah' => $totalHakNasabah,
                    'total_margin_bss'  => $totalMarginBss,
                ]
            );
        });

        return back()->with('success', "Periode {$periode->kode_periode} berhasil difinalisasi. Saldo Fix nasabah, Dana Tabungan Nasabah, dan Margin Kas BSS telah diperbarui.");
    }
}
