<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Nasabah;
use App\Models\PeriodePengepulan;
use App\Models\PeriodeTarifSandi;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SetoranController extends Controller
{
    public function store(Request $request)
    {
        // Normalisasi tanda koma desimal Indonesia (misal 1,250 -> 1.250) sebelum validasi (FR-05)
        if ($request->has('items') && is_array($request->items)) {
            $items = $request->items;
            foreach ($items as $idx => $item) {
                if (isset($item['berat_kg'])) {
                    $items[$idx]['berat_kg'] = str_replace(',', '.', trim((string) $item['berat_kg']));
                }
            }
            $request->merge(['items' => $items]);
        }

        $data = $request->validate([
            'nasabah_id'       => ['required', 'exists:nasabah,id'],
            'items'            => ['required', 'array', 'min:1'],
            'items.*.sandi_id' => ['required', 'exists:sandi_sampah,id'],
            'items.*.berat_kg' => ['required', 'numeric', 'gt:0', 'regex:/^\d+(\.\d{1,3})?$/'],
        ], [
            'items.*.berat_kg.gt'    => 'Berat setoran harus lebih dari 0 kg.',
            'items.*.berat_kg.regex' => 'Format berat maksimal 3 angka desimal (contoh: 1.250 kg).',
        ]);

        $nasabah = Nasabah::with('user')->findOrFail($data['nasabah_id']);
        if (! $nasabah->user || $nasabah->user->status_akun !== 'Aktif') {
            return back()->withErrors(['nasabah_id' => 'Nasabah tidak ditemukan atau berstatus Nonaktif.'])->withInput();
        }

        // Validasi semua sandi aktif
        foreach ($data['items'] as $idx => $item) {
            $sandi = SandiSampah::find($item['sandi_id']);
            if (! $sandi || ! $sandi->is_active) {
                return back()->withErrors(["items.{$idx}.sandi_id" => 'Sandi sampah tidak valid atau tidak aktif.'])->withInput();
            }
        }

        $hasil = DB::transaction(function () use ($data, $nasabah) {
            $periode = PeriodePengepulan::where('status', 'Berjalan')->lockForUpdate()->first();
            if (! $periode) {
                $periode = PeriodePengepulan::create([
                    'kode_periode'   => PeriodePengepulan::generateKodePeriode(),
                    'tanggal_mulai'  => now(),
                    'total_berat_kg' => 0,
                    'status'         => 'Berjalan',
                    'created_at'     => now(),
                ]);
            }

            $createdNotas = [];
            $totalBeratBatch = 0.0;

            foreach ($data['items'] as $item) {
                $sandi = SandiSampah::findOrFail($item['sandi_id']);
                $berat = round((float) $item['berat_kg'], 3);
                $hargaSnapshot = (float) $sandi->harga_acuan;
                $estimasi = round($berat * $hargaSnapshot, 2);

                $setoran = SetoranSampah::create([
                    'kode_nota'            => SetoranSampah::generateKodeNota(),
                    'nasabah_id'           => $nasabah->id,
                    'petugas_id'           => auth()->id(),
                    'sandi_id'             => $sandi->id,
                    'periode_id'           => $periode->id,
                    'tanggal_setor'        => now(),
                    'berat_kg'             => $berat,
                    'harga_acuan_snapshot' => $hargaSnapshot,
                    'estimasi_nilai'       => $estimasi,
                    'status'               => 'Tercatat',
                    'created_at'           => now(),
                ]);

                $totalBeratBatch = round($totalBeratBatch + $berat, 3);
                $createdNotas[] = $setoran->kode_nota;

                // Update atau buat baris periode_tarif_sandi (tarif_margin_per_kg tetap NULL hingga diisi Ketua - FR-12)
                $pts = PeriodeTarifSandi::firstOrCreate(
                    ['periode_id' => $periode->id, 'sandi_id' => $sandi->id],
                    [
                        'total_berat_sandi_kg' => 0,
                        'harga_acuan_periode'  => $hargaSnapshot,
                        'tarif_margin_per_kg'  => null,
                        'harga_fix_per_kg'     => null,
                    ]
                );
                $pts->total_berat_sandi_kg = round((float) $pts->total_berat_sandi_kg + $berat, 3);
                $pts->harga_acuan_periode = $hargaSnapshot;
                $pts->save();

                AuditLog::catat(
                    auth()->user(),
                    'Catat setoran sampah',
                    'setoran_sampah',
                    $setoran->id,
                    null,
                    $setoran->toArray()
                );
            }

            // Tambahkan berat seluruh nota ke periode berjalan tanpa memecah nota pemicu (FR-11 / BR-06)
            $periode->total_berat_kg = round((float) $periode->total_berat_kg + $totalBeratBatch, 3);
            $periode->save();

            $periodeTerbentuk = false;
            $threshold = (float) config('bss.periode_threshold_kg', 1000.0);

            if ((float) $periode->total_berat_kg >= $threshold && $periode->status === 'Berjalan') {
                $periode->update([
                    'status'            => 'Terbentuk',
                    'tanggal_terbentuk' => now(),
                ]);

                SetoranSampah::where('periode_id', $periode->id)
                    ->where('status', 'Tercatat')
                    ->update(['status' => 'Terkunci']);

                AuditLog::catat(
                    auth()->user(),
                    'Pembentukan periode pengepulan otomatis (>= 1.000 kg)',
                    'periode_pengepulan',
                    $periode->id,
                    ['status' => 'Berjalan'],
                    ['status' => 'Terbentuk', 'total_berat_kg' => $periode->total_berat_kg]
                );

                $periodeTerbentuk = true;
            }

            return [
                'notas'             => $createdNotas,
                'periode_kode'      => $periode->kode_periode,
                'periode_terbentuk' => $periodeTerbentuk,
            ];
        });

        $msg = 'Setoran berhasil dicatat (' . implode(', ', $hasil['notas']) . ').';
        if ($hasil['periode_terbentuk']) {
            $msg .= " Akumulasi mencapai >= 1.000 kg sehingga periode {$hasil['periode_kode']} otomatis terbentuk dan setoran dikunci.";
        }

        return back()->with('success', $msg);
    }

    public function void(Request $request, int $id)
    {
        $request->validate([
            'alasan' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'alasan.required' => 'Alasan pembatalan (void) wajib diisi.',
        ]);

        $setoran = SetoranSampah::findOrFail($id);

        if ((int) $setoran->petugas_id !== (int) auth()->id()) {
            abort(403, 'Hanya petugas pencatat yang dapat membatalkan (void) transaksi ini.');
        }

        if ($setoran->status !== 'Tercatat') {
            return back()->withErrors([
                'void' => 'Transaksi sudah terkunci atau sudah di-void sehingga tidak dapat dibatalkan.',
            ]);
        }

        DB::transaction(function () use ($setoran, $request) {
            $before = $setoran->toArray();

            $setoran->update([
                'status'      => 'Void',
                'alasan_void' => $request->alasan,
                'void_at'     => now(),
                'void_oleh'   => auth()->id(),
            ]);

            if ($setoran->periode_id) {
                $periode = PeriodePengepulan::where('id', $setoran->periode_id)->lockForUpdate()->first();
                if ($periode) {
                    $periode->total_berat_kg = max(0, round((float) $periode->total_berat_kg - (float) $setoran->berat_kg, 3));
                    $periode->save();

                    $pts = PeriodeTarifSandi::where('periode_id', $periode->id)
                        ->where('sandi_id', $setoran->sandi_id)
                        ->first();
                    if ($pts) {
                        $sisa = round((float) $pts->total_berat_sandi_kg - (float) $setoran->berat_kg, 3);
                        if ($sisa <= 0) {
                            $pts->delete();
                        } else {
                            $pts->total_berat_sandi_kg = $sisa;
                            $pts->save();
                        }
                    }
                }
            }

            AuditLog::catat(
                auth()->user(),
                'Void setoran sampah',
                'setoran_sampah',
                $setoran->id,
                $before,
                $setoran->fresh()->toArray(),
                $request->alasan
            );
        });

        return back()->with('success', "Setoran {$setoran->kode_nota} berhasil di-void.");
    }
}
