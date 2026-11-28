<?php

namespace App\Http\Controllers;

use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\KasBss;
use App\Models\KoreksiTabungan;
use App\Models\PengajuanPencairan;
use App\Models\PeriodePengepulan;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use App\Services\PdfReportService;
use App\Services\SpreadsheetService;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    /**
     * Susun data rekap & laporan keuangan terpisah (Dana Tabungan Nasabah vs Kas BSS) - FR-25, FR-35.
     */
    public static function buildReportData(?int $periodeId = null, ?string $kategori = null, ?string $sumberDana = null): array
    {
        $periodes = PeriodePengepulan::orderByDesc('id')->get();
        $selectedPeriode = $periodeId ? PeriodePengepulan::find($periodeId) : null;

        // 1. Rekap per Sandi & Kategori (kolom Jenis, Kategori, Kode, Harga sesuai FR-25)
        $sandis = SandiSampah::when($kategori, fn ($q) => $q->where('kategori', $kategori))
            ->orderBy('kode')
            ->get();

        $setoranQuery = SetoranSampah::with(['sandi', 'nasabah.user', 'periode'])
            ->where('status', '!=', 'Void');

        if ($selectedPeriode) {
            $setoranQuery->where('periode_id', $selectedPeriode->id);
        }
        if ($kategori) {
            $setoranQuery->whereHas('sandi', fn ($q) => $q->where('kategori', $kategori));
        }

        $setorans = $setoranQuery->orderBy('tanggal_setor')->orderBy('id')->get();

        $rekapSandi = [];
        foreach ($sandis as $sandi) {
            $rowsSandi = $setorans->where('sandi_id', $sandi->id);
            if ($selectedPeriode && $rowsSandi->isEmpty()) {
                continue;
            }
            $berat = round((float) $rowsSandi->sum('berat_kg'), 3);
            $estimasi = round((float) $rowsSandi->sum('estimasi_nilai'), 2);
            $nilaiFix = round((float) $rowsSandi->sum(fn ($r) => (float) ($r->nilai_fix ?? 0)), 2);
            $margin = round((float) $rowsSandi->sum(function ($r) {
                if ($r->nilai_fix === null) {
                    return 0;
                }
                return ((float) $r->harga_acuan_snapshot - (float) $r->harga_fix_snapshot) * (float) $r->berat_kg;
            }), 2);

            $rekapSandi[] = [
                'jenis'       => $sandi->jenis,
                'kategori'    => $sandi->kategori,
                'kode'        => $sandi->kode,
                'harga'       => (float) $sandi->harga_acuan,
                'total_berat' => $berat,
                'estimasi'    => $estimasi,
                'nilai_fix'   => $nilaiFix,
                'margin_bss'  => $margin,
            ];
        }

        // 2. Laporan Kas / Saldo Tabungan Nasabah (FR-35)
        // Kolom: No, Nama Nasabah, Tanggal Transaksi, Sandi dan Berat ("sandi / berat × harga per kg"), Debet, Kredit, Saldo
        $mutasiEntries = [];

        foreach ($setorans as $s) {
            $isFinal = $s->nilai_fix !== null;
            $harga = $isFinal ? (float) $s->harga_fix_snapshot : (float) $s->harga_acuan_snapshot;
            $kredit = $isFinal ? (float) $s->nilai_fix : 0.0;
            $beratFmt = number_format((float) $s->berat_kg, 3, ',', '.');
            $hargaFmt = number_format($harga, 0, ',', '.');

            $mutasiEntries[] = [
                'sort_at'        => $s->tanggal_setor?->timestamp ?? 0,
                'sort_id'        => $s->id,
                'nama_nasabah'   => $s->nasabah?->user?->nama_lengkap ?? '-',
                'tanggal'        => $s->tanggal_setor?->format('d M Y') ?? '-',
                'sandi_berat'    => ($s->sandi?->kode ?? '-') . " / {$beratFmt} × {$hargaFmt}",
                'status_label'   => $isFinal ? 'Final' : 'Estimasi (belum masuk Saldo Fix)',
                'debet'          => 0.0,
                'kredit'         => $kredit,
            ];
        }

        // Pencairan Selesai (hanya saat filter semua periode atau tanggal dalam periode)
        $pencairanQuery = PengajuanPencairan::with('nasabah.user')
            ->where('status', 'Selesai');
        if ($selectedPeriode) {
            $endDate = $selectedPeriode->tanggal_final ?? now();
            $pencairanQuery->whereBetween('selesai_at', [$selectedPeriode->tanggal_mulai, $endDate]);
        }
        foreach ($pencairanQuery->get() as $p) {
            $mutasiEntries[] = [
                'sort_at'        => $p->selesai_at?->timestamp ?? 0,
                'sort_id'        => 1000000 + $p->id,
                'nama_nasabah'   => $p->nasabah?->user?->nama_lengkap ?? '-',
                'tanggal'        => $p->selesai_at?->format('d M Y') ?? '-',
                'sandi_berat'    => 'Pencairan ' . ($p->kode_pengajuan ?? "PC-{$p->id}"),
                'status_label'   => 'Selesai',
                'debet'          => (float) $p->nominal,
                'kredit'         => 0.0,
            ];
        }

        // Koreksi Tabungan yang mengubah saldo
        $koreksiQuery = KoreksiTabungan::with('nasabah.user')->where('nominal_selisih', '!=', 0);
        if ($selectedPeriode) {
            $koreksiQuery->where('periode_asal_id', $selectedPeriode->id);
        }
        foreach ($koreksiQuery->get() as $k) {
            $selisih = (float) $k->nominal_selisih;
            $mutasiEntries[] = [
                'sort_at'        => $k->created_at?->timestamp ?? 0,
                'sort_id'        => 2000000 + $k->id,
                'nama_nasabah'   => $k->nasabah?->user?->nama_lengkap ?? '-',
                'tanggal'        => $k->created_at?->format('d M Y') ?? '-',
                'sandi_berat'    => $k->jenis_koreksi . ' — ' . $k->alasan,
                'status_label'   => 'Koreksi Audit',
                'debet'          => $selisih < 0 ? abs($selisih) : 0.0,
                'kredit'         => $selisih > 0 ? $selisih : 0.0,
            ];
        }

        usort($mutasiEntries, fn ($a, $b) => [$a['sort_at'], $a['sort_id']] <=> [$b['sort_at'], $b['sort_id']]);

        $saldoBerjalan = 0.0;
        $mutasiTabungan = [];
        foreach ($mutasiEntries as $idx => $entry) {
            $saldoBerjalan = round($saldoBerjalan + $entry['kredit'] - $entry['debet'], 2);
            $mutasiTabungan[] = [
                'no'           => $idx + 1,
                'nama_nasabah' => $entry['nama_nasabah'],
                'tanggal'      => $entry['tanggal'],
                'sandi_berat'  => $entry['sandi_berat'],
                'status_label' => $entry['status_label'],
                'debet'        => $entry['debet'],
                'kredit'       => $entry['kredit'],
                'saldo'        => $saldoBerjalan,
            ];
        }

        // 3. Laporan Kas BSS (Terpisah dari Dana Tabungan Nasabah)
        $kasQuery = KasBss::orderBy('tanggal_transaksi')->orderBy('id');
        if ($selectedPeriode) {
            $kasQuery->where(function ($q) use ($selectedPeriode) {
                $q->where(function ($sub) use ($selectedPeriode) {
                    $sub->where('referensi_tipe', 'PERIODE')
                        ->where('referensi_id', $selectedPeriode->id);
                })->orWhereBetween('tanggal_transaksi', [
                    $selectedPeriode->tanggal_mulai->toDateString(),
                    ($selectedPeriode->tanggal_final ?? now())->toDateString(),
                ]);
            });
        }
        $kasTransaksis = $kasQuery->get();

        $totalKasMasuk = round((float) $kasTransaksis->where('jenis_arus', 'Pemasukan')->sum('nominal'), 2);
        $totalKasKeluar = round((float) $kasTransaksis->where('jenis_arus', 'Pengeluaran')->sum('nominal'), 2);
        $saldoKasTotal = KasBss::hitungSaldo();
        $totalDanaTabungan = (float) DanaTabunganNasabah::current()->total_dana;
        $totalSaldoTersedia = round((float) BukuTabungan::sum('saldo_tersedia'), 2);

        return [
            'periodes'            => $periodes,
            'selectedPeriode'     => $selectedPeriode,
            'kategori'            => $kategori,
            'sumberDana'          => $sumberDana,
            'rekapSandi'          => $rekapSandi,
            'mutasiTabungan'      => $mutasiTabungan,
            'kasTransaksis'       => $kasTransaksis,
            'ringkasan'           => [
                'total_berat_kg'       => round((float) $setorans->sum('berat_kg'), 3),
                'total_hak_nasabah'    => round((float) $setorans->sum(fn ($r) => (float) ($r->nilai_fix ?? 0)), 2),
                'total_margin_periode' => round(array_sum(array_column($rekapSandi, 'margin_bss')), 2),
                'total_dana_tabungan'  => $totalDanaTabungan,
                'total_saldo_tersedia' => $totalSaldoTersedia,
                'kas_pemasukan'        => $totalKasMasuk,
                'kas_pengeluaran'      => $totalKasKeluar,
                'saldo_kas_bss'        => $saldoKasTotal,
            ],
        ];
    }

    public function exportExcel(Request $request)
    {
        try {
            $periodeId = $request->filled('periode_id') ? (int) $request->periode_id : null;
            $kategori = $request->input('kategori') ?: null;
            $sumber = $request->input('sumber_dana') ?: null;
            $report = static::buildReportData($periodeId, $kategori, $sumber);

            $sheets = [];

            $sheets[] = [
                'title'   => 'Rekap Sandi',
                'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga Acuan (Rp/kg)', 'Total Berat (kg)', 'Hak Nasabah (Rp)', 'Margin BSS (Rp)'],
                'rows'    => array_map(fn ($r) => [
                    $r['jenis'],
                    $r['kategori'],
                    $r['kode'],
                    $r['harga'],
                    $r['total_berat'],
                    $r['nilai_fix'],
                    $r['margin_bss'],
                ], $report['rekapSandi']),
            ];

            if ($sumber !== 'kas') {
                $sheets[] = [
                    'title'   => 'Dana Tabungan Nasabah',
                    'headers' => ['No', 'Nama Nasabah', 'Tanggal Transaksi', 'Sandi dan Berat', 'Debet (Rp)', 'Kredit (Rp)', 'Saldo (Rp)'],
                    'rows'    => array_map(fn ($m) => [
                        $m['no'],
                        $m['nama_nasabah'],
                        $m['tanggal'],
                        $m['sandi_berat'],
                        $m['debet'],
                        $m['kredit'],
                        $m['saldo'],
                    ], $report['mutasiTabungan']),
                ];
            }

            if ($sumber !== 'tabungan') {
                $sheets[] = [
                    'title'   => 'Kas BSS (Terpisah)',
                    'headers' => ['Tanggal', 'Jenis Arus', 'Kategori', 'Keterangan', 'Nominal (Rp)', 'Saldo Berjalan (Rp)'],
                    'rows'    => $report['kasTransaksis']->map(fn ($k) => [
                        $k->tanggal_transaksi?->format('Y-m-d') ?? '-',
                        $k->jenis_arus,
                        $k->kategori_kas,
                        $k->keterangan,
                        (float) $k->nominal,
                        (float) $k->saldo_berjalan,
                    ])->values()->all(),
                ];
            }

            $binary = SpreadsheetService::generateXlsx($sheets);
            $suffix = $report['selectedPeriode']?->kode_periode ?? 'semua-periode';

            return response($binary, 200, [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => "attachment; filename=\"laporan-bss-{$suffix}.xlsx\"",
            ]);
        } catch (\Throwable $e) {
            return back()->withErrors(['export' => 'Ekspor Excel gagal: ' . $e->getMessage()]);
        }
    }

    public function exportPdf(Request $request)
    {
        try {
            $periodeId = $request->filled('periode_id') ? (int) $request->periode_id : null;
            $kategori = $request->input('kategori') ?: null;
            $sumber = $request->input('sumber_dana') ?: null;
            $report = static::buildReportData($periodeId, $kategori, $sumber);

            $periodeLabel = $report['selectedPeriode']?->kode_periode ?? 'Semua Periode';
            $r = $report['ringkasan'];

            $sections = [
                [
                    'heading' => 'Ringkasan Keuangan (Dana Tabungan & Kas BSS Terpisah)',
                    'lines'   => [
                        "Periode: {$periodeLabel} | Dicetak: " . now()->format('d M Y H:i'),
                        'Total Berat Setoran Valid : ' . number_format($r['total_berat_kg'], 3, ',', '.') . ' kg',
                        'Total Dana Tabungan Nasabah: Rp ' . number_format($r['total_dana_tabungan'], 2, ',', '.'),
                        'Total Saldo Kas BSS       : Rp ' . number_format($r['saldo_kas_bss'], 2, ',', '.'),
                        'Pemasukan Kas (Filter)    : Rp ' . number_format($r['kas_pemasukan'], 2, ',', '.'),
                        'Pengeluaran Kas (Filter)  : Rp ' . number_format($r['kas_pengeluaran'], 2, ',', '.'),
                    ],
                ],
                [
                    'heading' => 'Rekap Sandi dan Harga (Jenis | Kategori | Kode | Harga | Berat | Hak Nasabah)',
                    'lines'   => empty($report['rekapSandi'])
                        ? ['Belum tersedia data transaksi pada filter ini.']
                        : array_map(fn ($row) => sprintf(
                            '%-18s | %-10s | %-4s | Rp %10s | %9s kg | Rp %12s',
                            mb_substr($row['jenis'], 0, 18),
                            mb_substr($row['kategori'], 0, 10),
                            $row['kode'],
                            number_format($row['harga'], 2, ',', '.'),
                            number_format($row['total_berat'], 3, ',', '.'),
                            number_format($row['nilai_fix'], 2, ',', '.')
                        ), $report['rekapSandi']),
                ],
            ];

            if ($sumber !== 'kas') {
                $sections[] = [
                    'heading' => 'Laporan Kas/Saldo Tabungan Nasabah',
                    'lines'   => empty($report['mutasiTabungan'])
                        ? ['Belum tersedia mutasi tabungan nasabah pada filter ini.']
                        : array_map(fn ($m) => sprintf(
                            '%2d. %-16s | %-11s | %-24s | D:%10s | K:%10s | S:%11s',
                            $m['no'],
                            mb_substr($m['nama_nasabah'], 0, 16),
                            $m['tanggal'],
                            mb_substr($m['sandi_berat'], 0, 24),
                            number_format($m['debet'], 2, ',', '.'),
                            number_format($m['kredit'], 2, ',', '.'),
                            number_format($m['saldo'], 2, ',', '.')
                        ), $report['mutasiTabungan']),
                ];
            }

            if ($sumber !== 'tabungan') {
                $sections[] = [
                    'heading' => 'Buku Besar Kas BSS (Terpisah)',
                    'lines'   => $report['kasTransaksis']->isEmpty()
                        ? ['Belum tersedia transaksi Kas BSS pada filter ini.']
                        : $report['kasTransaksis']->map(fn ($k) => sprintf(
                            '%-10s | %-11s | %-16s | Rp %12s | Saldo: Rp %12s',
                            $k->tanggal_transaksi?->format('Y-m-d') ?? '-',
                            $k->jenis_arus,
                            mb_substr($k->kategori_kas, 0, 16),
                            number_format((float) $k->nominal, 2, ',', '.'),
                            number_format((float) $k->saldo_berjalan, 2, ',', '.')
                        ))->values()->all(),
                ];
            }

            $pdf = PdfReportService::generate(
                'LAPORAN KEUANGAN BANK SAMPAH SYARIAH (BSS) UINSA',
                "Periode: {$periodeLabel}",
                $sections
            );

            $suffix = $report['selectedPeriode']?->kode_periode ?? 'semua-periode';

            return response($pdf, 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename=\"laporan-bss-{$suffix}.pdf\"",
            ]);
        } catch (\Throwable $e) {
            return back()->withErrors(['export' => 'Ekspor PDF gagal: ' . $e->getMessage()]);
        }
    }
}

