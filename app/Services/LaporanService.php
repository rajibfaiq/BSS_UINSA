<?php

namespace App\Services;

use App\Models\DanaTabunganNasabah;
use App\Models\KasBss;
use App\Models\PengajuanPencairan;
use App\Models\PeriodePengepulan;
use App\Models\PeriodeTarifSandi;
use App\Models\SetoranSampah;
use App\Support\Money;
use Illuminate\Support\Collection;

class LaporanService
{
    public function rekap(?int $periodeId = null): array
    {
        $periodeQuery = PeriodePengepulan::query()->where('status', 'Final');
        if ($periodeId !== null) {
            $periodeQuery->where('id', $periodeId);
        }
        $periodes = $periodeQuery->orderByDesc('id')->get();
        $periodeIds = $periodes->pluck('id');

        $tarifs = $periodeIds->isEmpty()
            ? collect()
            : PeriodeTarifSandi::with('sandi')
                ->whereIn('periode_id', $periodeIds)
                ->get();

        $items = [];
        $groupedBySandi = $tarifs->groupBy('sandi_id');

        $totalBerat = '0.000';
        $totalNilaiKotor = '0.00';
        $totalHakNasabah = '0.00';
        $totalMarginBss = '0.00';

        $setoransFinal = $periodeIds->isEmpty()
            ? collect()
            : SetoranSampah::with('sandi')
                ->whereIn('periode_id', $periodeIds)
                ->where('status', 'Terkunci')
                ->get()
                ->groupBy('sandi_id');

        foreach ($groupedBySandi as $sandiId => $rows) {
            $first = $rows->first();
            $sandi = $first->sandi;

            $beratSandi = '0.000';
            $kotorSandi = '0.00';
            $hakSandi = '0.00';

            foreach ($setoransFinal->get($sandiId, collect()) as $s) {
                $b = (string) $s->berat_kg;
                $beratSandi = Money::add($beratSandi, $b, 3);
                $kotorSandi = Money::add($kotorSandi, Money::mul($b, (string) $s->harga_acuan_snapshot, 2), 2);
                $hakSandi = Money::add($hakSandi, (string) ($s->nilai_fix ?? '0.00'), 2);
            }

            $marginSandi = Money::sub($kotorSandi, $hakSandi, 2);

            $items[] = [
                'kode' => $sandi?->kode,
                'jenis' => $sandi?->jenis,
                'kategori' => $sandi?->kategori,
                'harga_acuan' => (string) $first->harga_acuan_periode,
                'harga_fix' => (string) ($first->harga_fix_per_kg ?? '0.00'),
                'tarif_margin' => (string) ($first->tarif_margin_per_kg ?? '0.00'),
                'total_berat_kg' => $beratSandi,
                'nilai_kotor' => $kotorSandi,
                'hak_nasabah' => $hakSandi,
                'margin_bss' => $marginSandi,
            ];

            $totalBerat = Money::add($totalBerat, $beratSandi, 3);
            $totalNilaiKotor = Money::add($totalNilaiKotor, $kotorSandi, 2);
            $totalHakNasabah = Money::add($totalHakNasabah, $hakSandi, 2);
            $totalMarginBss = Money::add($totalMarginBss, $marginSandi, 2);
        }

        // Ringkasan Kas BSS (terpisah dari Dana Tabungan Nasabah)
        $kasQuery = KasBss::query();
        if ($periodeId !== null) {
            $kasQuery->where('referensi_tipe', 'periode_pengepulan')
                ->where('referensi_id', $periodeId);
        }
        $kasRows = $kasQuery->get();

        $kasMasuk = '0.00';
        $kasKeluar = '0.00';
        foreach ($kasRows as $k) {
            if (in_array($k->jenis_arus, ['Masuk', 'Pemasukan'], true)) {
                $kasMasuk = Money::add($kasMasuk, (string) $k->nominal, 2);
            } else {
                $kasKeluar = Money::add($kasKeluar, (string) $k->nominal, 2);
            }
        }

        $lastKas = KasBss::orderByDesc('tanggal_transaksi')->orderByDesc('id')->first();
        $danaSingleton = DanaTabunganNasabah::first();

        return [
            'items' => $items,
            'by_kategori' => collect($items)->groupBy('kategori')->map(fn (Collection $g, string $kat) => [
                'kategori' => $kat,
                'total_berat_kg' => $g->reduce(fn ($c, $i) => Money::add($c, $i['total_berat_kg'], 3), '0.000'),
                'total_hak_nasabah' => $g->reduce(fn ($c, $i) => Money::add($c, $i['hak_nasabah'], 2), '0.00'),
                'total_margin_bss' => $g->reduce(fn ($c, $i) => Money::add($c, $i['margin_bss'], 2), '0.00'),
            ])->values()->all(),
            'ringkasan_keuangan' => [
                'sumber_dana_tabungan_nasabah' => [
                    'total_berat_kg' => $totalBerat,
                    'total_nilai_kotor' => $totalNilaiKotor,
                    'total_hak_nasabah' => $totalHakNasabah,
                    'saldo_dana_tabungan_nasabah' => $danaSingleton ? (string) $danaSingleton->total_dana : '0.00',
                ],
                'sumber_dana_kas_bss' => [
                    'total_margin_bss' => $totalMarginBss,
                    'total_kas_masuk' => $kasMasuk,
                    'total_kas_keluar' => $kasKeluar,
                    'saldo_kas_bss' => $lastKas ? (string) $lastKas->saldo_berjalan : '0.00',
                ],
            ],
        ];
    }

    public function saldoTabungan(?int $periodeId = null, ?int $nasabahId = null): array
    {
        $setoranQuery = SetoranSampah::with(['nasabah.user', 'sandi', 'periode'])
            ->where('status', 'Terkunci')
            ->whereHas('periode', fn ($p) => $p->where('status', 'Final'));

        if ($periodeId !== null) {
            $setoranQuery->where('periode_id', $periodeId);
        }
        if ($nasabahId !== null) {
            $setoranQuery->where('nasabah_id', $nasabahId);
        }

        $setorans = $setoranQuery->get();

        $pencairanQuery = PengajuanPencairan::with('nasabah.user')->where('status', 'Selesai');
        if ($nasabahId !== null) {
            $pencairanQuery->where('nasabah_id', $nasabahId);
        }
        $pencairans = $periodeId === null
            ? $pencairanQuery->get()
            : collect();

        $entries = collect();

        foreach ($setorans as $s) {
            $kode = $s->sandi?->kode ?? '-';
            $beratFormatted = $this->formatBeratId((string) $s->berat_kg);
            $hargaFormatted = $this->formatHargaId((string) ($s->harga_fix_snapshot ?? '0.00'));

            $entries->push([
                'sort_at' => $s->periode?->tanggal_final ?? $s->tanggal_setor,
                'sort_order' => 1,
                'nasabah_id' => $s->nasabah_id,
                'nama_nasabah' => $s->nasabah?->user?->nama_lengkap ?? '-',
                'tanggal_transaksi' => ($s->periode?->tanggal_final ?? $s->tanggal_setor)?->toDateString(),
                'keterangan' => "{$kode} / {$beratFormatted} × {$hargaFormatted}",
                'debet' => '0.00',
                'kredit' => (string) ($s->nilai_fix ?? '0.00'),
            ]);
        }

        foreach ($pencairans as $p) {
            $entries->push([
                'sort_at' => $p->selesai_at ?? $p->created_at,
                'sort_order' => 2,
                'nasabah_id' => $p->nasabah_id,
                'nama_nasabah' => $p->nasabah?->user?->nama_lengkap ?? '-',
                'tanggal_transaksi' => ($p->selesai_at ?? $p->created_at)?->toDateString(),
                'keterangan' => 'Pencairan ('.($p->no_pengajuan ?? 'PC-'.$p->id).')',
                'debet' => (string) $p->nominal,
                'kredit' => '0.00',
            ]);
        }

        $sorted = $entries->sortBy([
            ['sort_at', 'asc'],
            ['sort_order', 'asc'],
        ])->values();

        $runningByNasabah = [];
        $rows = [];
        foreach ($sorted as $idx => $row) {
            $nid = (int) $row['nasabah_id'];
            $running = $runningByNasabah[$nid] ?? '0.00';
            $running = Money::add($running, $row['kredit'], 2);
            $running = Money::sub($running, $row['debet'], 2);
            $runningByNasabah[$nid] = $running;

            $rows[] = [
                'no' => $idx + 1,
                'nasabah_id' => $nid,
                'nama_nasabah' => $row['nama_nasabah'],
                'tanggal_transaksi' => $row['tanggal_transaksi'],
                'keterangan' => $row['keterangan'],
                'debet' => $row['debet'],
                'kredit' => $row['kredit'],
                'saldo_berjalan' => $running,
            ];
        }

        return $rows;
    }

    private function formatBeratId(string $berat): string
    {
        $parts = explode('.', Money::formatWeight($berat));
        $intPart = number_format((int) $parts[0], 0, ',', '.');
        $decPart = rtrim($parts[1] ?? '', '0');

        return $decPart !== '' ? "{$intPart},{$decPart}" : $intPart;
    }

    private function formatHargaId(string $harga): string
    {
        $parts = explode('.', Money::roundRupiah($harga));
        $intPart = number_format((int) $parts[0], 0, ',', '.');
        $decPart = rtrim($parts[1] ?? '', '0');

        return $decPart !== '' ? "{$intPart},{$decPart}" : $intPart;
    }
}
