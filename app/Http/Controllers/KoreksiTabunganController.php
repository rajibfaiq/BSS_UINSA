<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\KoreksiTabungan;
use App\Models\Nasabah;
use App\Models\PeriodePengepulan;
use App\Models\PeriodeTarifSandi;
use App\Models\RiwayatDanaTabungan;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KoreksiTabunganController extends Controller
{
    /**
     * Koreksi transaksi non-Final oleh Admin (FR-30 / UC-13 S-1).
     * Transaksi pada periode Final ditolak dari metode ini.
     */
    public function koreksiNonFinal(Request $request, int $setoranId)
    {
        if ($request->has('berat_kg')) {
            $request->merge(['berat_kg' => str_replace(',', '.', trim((string) $request->berat_kg))]);
        }

        $data = $request->validate([
            'sandi_id'        => ['required', 'exists:sandi_sampah,id'],
            'berat_kg'        => ['required', 'numeric', 'gt:0', 'regex:/^\d+(\.\d{1,3})?$/'],
            'alasan'          => ['required', 'string', 'min:5', 'max:500'],
            'bukti_pendukung' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'alasan.required'          => 'Alasan koreksi wajib diisi.',
            'bukti_pendukung.required' => 'Bukti pendukung koreksi wajib diunggah.',
        ]);

        $setoran = SetoranSampah::with('periode')->findOrFail($setoranId);

        if (($setoran->periode && $setoran->periode->isFinal()) || $setoran->status === 'Sudah Dikepulkan') {
            return back()->withErrors([
                'koreksi' => 'Transaksi periode Final tidak dapat diubah langsung. Gunakan mekanisme Penyesuaian Khusus Periode Final.',
            ]);
        }

        if ($setoran->status === 'Void') {
            return back()->withErrors(['koreksi' => 'Transaksi yang sudah di-void tidak dapat dikoreksi sebagai non-Final.']);
        }

        $buktiPath = $request->file('bukti_pendukung')->store('bukti-koreksi', 'public');
        $sandiBaru = SandiSampah::findOrFail($data['sandi_id']);
        $beratBaru = round((float) $data['berat_kg'], 3);

        DB::transaction(function () use ($setoran, $sandiBaru, $beratBaru, $data, $buktiPath) {
            $before = $setoran->toArray();
            $beratLama = (float) $setoran->berat_kg;
            $sandiLamaId = (int) $setoran->sandi_id;

            $hargaSnapshot = ((int) $sandiBaru->id === $sandiLamaId)
                ? (float) $setoran->harga_acuan_snapshot
                : (float) $sandiBaru->harga_acuan;
            $estimasiBaru = round($beratBaru * $hargaSnapshot, 2);

            if ($setoran->periode_id) {
                $periode = PeriodePengepulan::where('id', $setoran->periode_id)->lockForUpdate()->first();
                if ($periode) {
                    $periode->total_berat_kg = max(0, round((float) $periode->total_berat_kg - $beratLama + $beratBaru, 3));
                    $periode->save();

                    $ptsLama = PeriodeTarifSandi::where('periode_id', $periode->id)
                        ->where('sandi_id', $sandiLamaId)
                        ->first();
                    if ($ptsLama) {
                        $sisa = round((float) $ptsLama->total_berat_sandi_kg - $beratLama, 3);
                        if ($sisa <= 0 && $sandiLamaId !== (int) $sandiBaru->id) {
                            $ptsLama->delete();
                        } else {
                            $ptsLama->total_berat_sandi_kg = max(0, $sisa);
                            $ptsLama->save();
                        }
                    }

                    $ptsBaru = PeriodeTarifSandi::firstOrCreate(
                        ['periode_id' => $periode->id, 'sandi_id' => $sandiBaru->id],
                        [
                            'total_berat_sandi_kg' => 0,
                            'harga_acuan_periode'  => $hargaSnapshot,
                            'tarif_margin_per_kg'  => null,
                            'harga_fix_per_kg'     => null,
                        ]
                    );
                    $ptsBaru->total_berat_sandi_kg = round((float) $ptsBaru->total_berat_sandi_kg + $beratBaru, 3);
                    $ptsBaru->save();
                }
            }

            $setoran->update([
                'sandi_id'             => $sandiBaru->id,
                'berat_kg'             => $beratBaru,
                'harga_acuan_snapshot' => $hargaSnapshot,
                'estimasi_nilai'       => $estimasiBaru,
            ]);

            KoreksiTabungan::create([
                'nasabah_id'           => $setoran->nasabah_id,
                'setoran_asal_id'      => $setoran->id,
                'periode_asal_id'      => $setoran->periode_id,
                'jenis_koreksi'        => 'Koreksi Non-Final',
                'nominal_selisih'      => 0,
                'alasan'               => $data['alasan'],
                'bukti_pendukung_path' => $buktiPath,
                'dibuat_oleh'          => auth()->id(),
                'created_at'           => now(),
            ]);

            AuditLog::catat(
                auth()->user(),
                'Koreksi transaksi setoran non-Final',
                'setoran_sampah',
                $setoran->id,
                $before,
                $setoran->fresh()->toArray(),
                $data['alasan']
            );
        });

        return back()->with('success', "Koreksi transaksi non-Final {$setoran->kode_nota} berhasil disimpan dan diaudit.");
    }

    /**
     * Penyesuaian khusus periode Final, penambahan catatan berbukti, atau pembatalan berjejak baru (FR-30 / UC-13 S-2 & S-3).
     * Memperbarui Saldo Fix nasabah & total Dana Tabungan Nasabah secara atomik bersama Audit Log.
     */
    public function penyesuaianKhusus(Request $request)
    {
        $data = $request->validate([
            'nasabah_id'      => ['required', 'exists:nasabah,id'],
            'setoran_asal_id' => ['nullable', 'exists:setoran_sampah,id'],
            'periode_asal_id' => ['nullable', 'exists:periode_pengepulan,id'],
            'jenis_koreksi'   => ['required', 'in:Penyesuaian Periode Final,Penambahan Catatan,Pembatalan Transaksi Final'],
            'nominal_selisih' => ['required', 'numeric', 'not_in:0'],
            'alasan'          => ['required', 'string', 'min:5', 'max:500'],
            'bukti_pendukung' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'nominal_selisih.not_in'   => 'Nominal selisih tidak boleh nol.',
            'alasan.required'          => 'Alasan koreksi wajib diisi.',
            'bukti_pendukung.required' => 'Bukti pendukung yang sah wajib diunggah.',
        ]);

        $nasabah = Nasabah::findOrFail($data['nasabah_id']);
        $selisih = round((float) $data['nominal_selisih'], 2);
        $buktiPath = $request->file('bukti_pendukung')->store('bukti-koreksi', 'public');

        $error = DB::transaction(function () use ($nasabah, $data, $selisih, $buktiPath) {
            $buku = BukuTabungan::where('nasabah_id', $nasabah->id)->lockForUpdate()->firstOrFail();

            $saldoSebelum = (float) $buku->saldo_fix_total;
            $saldoSesudah = round($saldoSebelum + $selisih, 2);

            if ($saldoSesudah < 0) {
                return 'Penyesuaian ditolak karena membuat Saldo Fix menjadi negatif.';
            }

            if ($saldoSesudah < (float) $buku->saldo_tertahan_pencairan) {
                return 'Penyesuaian ditolak karena Saldo Fix tidak boleh kurang dari saldo tertahan pencairan.';
            }

            $before = [
                'saldo_fix_total' => $saldoSebelum,
                'saldo_tersedia'  => (float) $buku->saldo_tersedia,
            ];

            $koreksi = KoreksiTabungan::create([
                'nasabah_id'           => $nasabah->id,
                'setoran_asal_id'      => $data['setoran_asal_id'] ?? null,
                'periode_asal_id'      => $data['periode_asal_id'] ?? null,
                'jenis_koreksi'        => $data['jenis_koreksi'],
                'nominal_selisih'      => $selisih,
                'alasan'               => $data['alasan'],
                'bukti_pendukung_path' => $buktiPath,
                'dibuat_oleh'          => auth()->id(),
                'created_at'           => now(),
            ]);

            $buku->saldo_fix_total = $saldoSesudah;
            $buku->hitungUlangSaldo();

            RiwayatDanaTabungan::create([
                'nasabah_id'     => $nasabah->id,
                'jenis'          => 'Koreksi',
                'nominal'        => $selisih,
                'saldo_sebelum'  => $saldoSebelum,
                'saldo_sesudah'  => $saldoSesudah,
                'keterangan'     => "{$data['jenis_koreksi']}: {$data['alasan']}",
                'referensi_tipe' => 'KOREKSI',
                'referensi_id'   => $koreksi->id,
                'dibuat_oleh'    => auth()->id(),
                'created_at'     => now(),
            ]);

            DanaTabunganNasabah::sinkronkanTotal();

            $after = [
                'koreksi_id'      => $koreksi->id,
                'saldo_fix_total' => (float) $buku->saldo_fix_total,
                'saldo_tersedia'  => (float) $buku->saldo_tersedia,
                'nominal_selisih' => $selisih,
            ];

            AuditLog::catat(
                auth()->user(),
                $data['jenis_koreksi'],
                'koreksi_tabungan',
                $koreksi->id,
                $before,
                $after,
                $data['alasan']
            );

            return null;
        });

        if ($error) {
            return back()->withErrors(['koreksi' => $error])->withInput();
        }

        return back()->with('success', 'Penyesuaian buku tabungan beraudit berhasil diterapkan dan total Dana Tabungan Nasabah telah diperbarui.');
    }
}

