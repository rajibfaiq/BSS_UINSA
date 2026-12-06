<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\KasBss;
use App\Models\MutasiDanaTabungan;
use App\Models\PeriodePengepulan;
use App\Models\PeriodeTarifSandi;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\CodeGenerator;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class PeriodeService
{
    public function currentAccumulation(): array
    {
        $setorans = SetoranSampah::whereNull('periode_id')
            ->where('status', 'Tercatat')
            ->get(['berat_kg']);

        $totalBerat = '0.000';
        foreach ($setorans as $s) {
            $totalBerat = Money::add($totalBerat, (string) $s->berat_kg, 3);
        }

        $threshold = (string) config('bss.period_threshold_kg', '1000.000');

        return [
            'total_berat_kg' => $totalBerat,
            'ambang_kg' => Money::formatWeight($threshold),
            'jumlah_nota' => $setorans->count(),
            'sisa_menuju_ambang_kg' => Money::compare($totalBerat, $threshold) >= 0
                ? '0.000'
                : Money::sub($threshold, $totalBerat, 3),
        ];
    }

    public function createIfThresholdReached(User $actor): ?PeriodePengepulan
    {
        $unperiodized = SetoranSampah::whereNull('periode_id')
            ->where('status', 'Tercatat')
            ->lockForUpdate()
            ->orderBy('tanggal_setor')
            ->orderBy('id')
            ->get();

        if ($unperiodized->isEmpty()) {
            return null;
        }

        $totalBerat = '0.000';
        foreach ($unperiodized as $s) {
            $totalBerat = Money::add($totalBerat, (string) $s->berat_kg, 3);
        }

        $threshold = (string) config('bss.period_threshold_kg', '1000.000');
        if (Money::compare($totalBerat, $threshold) < 0) {
            return null;
        }

        $periode = PeriodePengepulan::create([
            'kode_periode' => CodeGenerator::nextPeriodeCode(),
            'tanggal_mulai' => $unperiodized->first()->tanggal_setor,
            'tanggal_terbentuk' => now(),
            'total_berat_kg' => $totalBerat,
            'total_nilai_kotor' => '0.00',
            'total_hak_nasabah' => '0.00',
            'total_margin_bss' => '0.00',
            'status' => 'Terbentuk',
            'created_at' => now(),
        ]);

        SetoranSampah::whereIn('id', $unperiodized->pluck('id'))
            ->update([
                'periode_id' => $periode->id,
                'status' => 'Terkunci',
            ]);

        $groupedBySandi = $unperiodized->groupBy('sandi_id');
        $sandis = SandiSampah::whereIn('id', $groupedBySandi->keys())->get()->keyBy('id');

        foreach ($groupedBySandi as $sandiId => $items) {
            $beratSandi = '0.000';
            foreach ($items as $item) {
                $beratSandi = Money::add($beratSandi, (string) $item->berat_kg, 3);
            }

            $hargaAcuan = $sandis->get($sandiId)?->harga_acuan ?? $items->first()->harga_acuan_snapshot;

            PeriodeTarifSandi::create([
                'periode_id' => $periode->id,
                'sandi_id' => $sandiId,
                'total_berat_sandi_kg' => $beratSandi,
                'harga_acuan_periode' => Money::roundRupiah((string) $hargaAcuan),
                'tarif_margin_per_kg' => null,
                'harga_fix_per_kg' => null,
            ]);
        }

        AuditLogger::log(
            $actor->id,
            'Bentuk Periode Pengepulan Otomatis',
            'periode_pengepulan',
            $periode->id,
            null,
            [
                'kode_periode' => $periode->kode_periode,
                'total_berat_kg' => $totalBerat,
                'jumlah_setoran' => $unperiodized->count(),
            ]
        );

        return $periode->fresh(['tarifSandis.sandi']);
    }

    public function updateTarifMargin(int $periodeId, int $sandiId, string $marginPerKg, User $ketua): PeriodeTarifSandi
    {
        if ($ketua->role !== 'ketua') {
            throw new DomainException('Hanya Ketua BSS yang berwenang mengatur tarif margin.', 'FORBIDDEN_ROLE', 403);
        }

        return DB::transaction(function () use ($periodeId, $sandiId, $marginPerKg, $ketua) {
            $periode = PeriodePengepulan::lockForUpdate()->findOrFail($periodeId);

            if ($periode->status === 'Final') {
                throw new DomainException(
                    'Periode sudah berstatus Final; tarif margin tidak dapat diubah.',
                    'PERIODE_ALREADY_FINAL',
                    422
                );
            }

            $tarif = PeriodeTarifSandi::where('periode_id', $periode->id)
                ->where('sandi_id', $sandiId)
                ->lockForUpdate()
                ->firstOrFail();

            $marginFormatted = Money::roundRupiah($marginPerKg);
            if (Money::compare($marginFormatted, '0') < 0) {
                throw new DomainException('Tarif margin tidak boleh negatif.', 'INVALID_MARGIN', 422);
            }

            $minSnapshot = $this->minSnapshotForSandi($periode->id, $sandiId, (string) $tarif->harga_acuan_periode);
            if (Money::compare($marginFormatted, $minSnapshot) > 0) {
                throw new DomainException(
                    'Tarif margin tidak boleh melebihi harga snapshot terendah sandi pada periode ini.',
                    'MARGIN_EXCEEDS_ACUAN',
                    422
                );
            }

            $sebelum = $tarif->only(['tarif_margin_per_kg']);
            $tarif->update(['tarif_margin_per_kg' => $marginFormatted]);

            AuditLogger::log(
                $ketua->id,
                'Atur Tarif Margin Periode',
                'periode_tarif_sandi',
                $tarif->id,
                $sebelum,
                ['tarif_margin_per_kg' => $marginFormatted]
            );

            return $tarif->fresh('sandi');
        });
    }

    public function finalize(int $periodeId, User $ketua, ?callable $beforeCommitHook = null): PeriodePengepulan
    {
        if ($ketua->role !== 'ketua') {
            throw new DomainException('Hanya Ketua BSS yang berwenang memfinalisasi periode.', 'FORBIDDEN_ROLE', 403);
        }

        return DB::transaction(function () use ($periodeId, $ketua, $beforeCommitHook) {
            $periode = PeriodePengepulan::lockForUpdate()->findOrFail($periodeId);

            if ($periode->status === 'Final') {
                throw new DomainException('Periode ini sudah berstatus Final.', 'PERIODE_ALREADY_FINAL', 422);
            }

            $tarifs = PeriodeTarifSandi::where('periode_id', $periode->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('sandi_id');

            if ($tarifs->isEmpty()) {
                throw new DomainException('Periode tidak memiliki daftar tarif sandi.', 'EMPTY_TARIF', 422);
            }

            // 1. Validasi seluruh tarif margin terhadap harga snapshot terendah sandi (PER-03, K-1)
            foreach ($tarifs as $tarif) {
                if ($tarif->tarif_margin_per_kg === null) {
                    throw new DomainException(
                        'Semua tarif margin per sandi wajib diisi sebelum finalisasi.',
                        'INCOMPLETE_MARGIN',
                        422
                    );
                }

                $margin = (string) $tarif->tarif_margin_per_kg;
                $acuan = (string) $tarif->harga_acuan_periode;
                $minSnapshot = $this->minSnapshotForSandi($periode->id, (int) $tarif->sandi_id, $acuan);

                if (Money::compare($margin, '0') < 0 || Money::compare($margin, $minSnapshot) > 0) {
                    throw new DomainException(
                        'Terdapat tarif margin tidak valid (negatif atau melebihi harga snapshot terendah).',
                        'INVALID_MARGIN',
                        422
                    );
                }

                // 2. Simpan ringkasan harga_fix_per_kg pada periode_tarif_sandi
                $tarif->update([
                    'harga_fix_per_kg' => Money::sub($acuan, $margin, 2),
                ]);
            }

            $setorans = SetoranSampah::where('periode_id', $periode->id)
                ->where('status', 'Terkunci')
                ->lockForUpdate()
                ->get();

            $totalNilaiKotor = '0.00';
            $totalHakNasabah = '0.00';
            $hakPerNasabah = [];

            // 3. Isi harga_fix_snapshot & nilai_fix per setoran dari harga_acuan_snapshot masing-masing (K-1, K-5)
            DB::statement('SET @bss_finalizing_periode = 1');
            try {
                foreach ($setorans as $setoran) {
                    $tarif = $tarifs->get($setoran->sandi_id);
                    $marginPerKg = (string) $tarif->tarif_margin_per_kg;
                    $hargaSnapshot = Money::roundRupiah((string) $setoran->harga_acuan_snapshot);
                    $hargaFixSetoran = Money::sub($hargaSnapshot, $marginPerKg, 2);
                    $berat = (string) $setoran->berat_kg;

                    $nilaiKotorItem = Money::mul($berat, $hargaSnapshot, 2);
                    $nilaiFixItem = Money::mul($berat, $hargaFixSetoran, 2);

                    $setoran->update([
                        'harga_fix_snapshot' => $hargaFixSetoran,
                        'nilai_fix' => $nilaiFixItem,
                    ]);

                    $totalNilaiKotor = Money::add($totalNilaiKotor, $nilaiKotorItem, 2);
                    $totalHakNasabah = Money::add($totalHakNasabah, $nilaiFixItem, 2);
                    $hakPerNasabah[$setoran->nasabah_id] = Money::add(
                        $hakPerNasabah[$setoran->nasabah_id] ?? '0.00',
                        $nilaiFixItem,
                        2
                    );
                }
            } finally {
                DB::statement('SET @bss_finalizing_periode = 0');
            }

            $totalMarginBss = Money::sub($totalNilaiKotor, $totalHakNasabah, 2);

            // 4 & 5. Tambah saldo buku tabungan setiap nasabah + catat mutasi_dana_tabungan + dana_tabungan_nasabah
            $danaSingleton = DanaTabunganNasabah::lockForUpdate()->first();
            if (! $danaSingleton) {
                $danaSingleton = DanaTabunganNasabah::create([
                    'total_dana' => '0.00',
                    'updated_at' => now(),
                ]);
            }

            foreach ($hakPerNasabah as $nasabahId => $nominalHak) {
                $buku = BukuTabungan::where('nasabah_id', $nasabahId)->lockForUpdate()->firstOrFail();
                $newFixTotal = Money::add((string) $buku->saldo_fix_total, $nominalHak, 2);
                $newTersedia = Money::sub($newFixTotal, (string) $buku->saldo_tertahan_pencairan, 2);

                $buku->update([
                    'saldo_fix_total' => $newFixTotal,
                    'saldo_tersedia' => $newTersedia,
                    'updated_at' => now(),
                ]);

                MutasiDanaTabungan::create([
                    'nasabah_id' => $nasabahId,
                    'jenis' => 'Tambah',
                    'nominal' => $nominalHak,
                    'saldo_dana_setelah' => $newFixTotal,
                    'referensi_tipe' => 'periode_final',
                    'referensi_id' => $periode->id,
                    'created_at' => now(),
                ]);
            }

            $danaSingleton->update([
                'total_dana' => Money::add((string) $danaSingleton->total_dana, $totalHakNasabah, 2),
                'updated_at' => now(),
            ]);

            // 6. Catat margin ke Kas BSS (terpisah dari Dana Tabungan Nasabah)
            $lastKas = KasBss::lockForUpdate()->orderByDesc('id')->first();
            $saldoKasSebelum = $lastKas ? (string) $lastKas->saldo_berjalan : '0.00';
            $saldoKasSetelah = Money::add($saldoKasSebelum, $totalMarginBss, 2);

            KasBss::create([
                'kode_referensi' => "{$periode->kode_periode}-MRG",
                'tanggal_transaksi' => now()->toDateString(),
                'jenis_arus' => 'Masuk',
                'kategori_kas' => 'Margin',
                'nominal' => $totalMarginBss,
                'saldo_berjalan' => $saldoKasSetelah,
                'keterangan' => "Margin periode {$periode->kode_periode}",
                'referensi_tipe' => 'periode_pengepulan',
                'referensi_id' => $periode->id,
                'is_locked' => true,
                'status' => 'Tercatat',
                'dicatat_oleh' => $ketua->id,
                'created_at' => now(),
            ]);

            // Hook opsional untuk simulasi kegagalan di test (NFR-13 rollback test)
            if ($beforeCommitHook) {
                $beforeCommitHook();
            }

            // 7. Finalisasi status periode + audit log
            $periode->update([
                'total_nilai_kotor' => $totalNilaiKotor,
                'total_hak_nasabah' => $totalHakNasabah,
                'total_margin_bss' => $totalMarginBss,
                'status' => 'Final',
                'tanggal_final' => now(),
                'difinalisasi_oleh' => $ketua->id,
            ]);

            AuditLogger::log(
                $ketua->id,
                'Finalisasi Periode Pengepulan',
                'periode_pengepulan',
                $periode->id,
                ['status' => 'Terbentuk'],
                [
                    'status' => 'Final',
                    'total_nilai_kotor' => $totalNilaiKotor,
                    'total_hak_nasabah' => $totalHakNasabah,
                    'total_margin_bss' => $totalMarginBss,
                ]
            );

            return $periode->fresh(['tarifSandis.sandi']);
        });
    }

    private function minSnapshotForSandi(int $periodeId, int $sandiId, string $fallback): string
    {
        $min = SetoranSampah::where('periode_id', $periodeId)
            ->where('sandi_id', $sandiId)
            ->where('status', '!=', 'Void')
            ->min('harga_acuan_snapshot');

        return Money::roundRupiah((string) ($min ?? $fallback));
    }
}
