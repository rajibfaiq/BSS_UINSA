<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\DanaTabunganNasabah;
use App\Models\KasBss;
use App\Models\LogImporKeanggotaan;
use App\Models\PendaftaranNasabah;
use App\Models\PengajuanPencairan;
use App\Models\PeriodePengepulan;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use App\Models\User;
use App\Support\Money;

class DashboardService
{
    public function __construct(
        private readonly BukuTabunganService $bukuTabunganService,
    ) {}

    public function forUser(User $user): array
    {
        $periodeBerjalan = $this->periodeBerjalanWidget();

        return match ($user->role) {
            'nasabah' => $this->nasabahDashboard($user, $periodeBerjalan),
            'petugas_piket' => $this->petugasDashboard($user, $periodeBerjalan),
            'bendahara' => $this->bendaharaDashboard($periodeBerjalan),
            'admin' => $this->adminDashboard($periodeBerjalan),
            'ketua' => $this->ketuaDashboard($periodeBerjalan),
            default => [
                'title' => 'Dashboard',
                'description' => 'Ringkasan aktivitas portal.',
                'metrics' => [],
                'activity' => [],
                'periodeBerjalan' => $periodeBerjalan,
            ],
        };
    }

    private function periodeBerjalanWidget(): array
    {
        $pendingSetoran = SetoranSampah::whereNull('periode_id')
            ->where('status', 'Tercatat')
            ->get(['berat_kg']);

        $totalBerat = '0.000';
        foreach ($pendingSetoran as $item) {
            $totalBerat = Money::add($totalBerat, (string) $item->berat_kg, 3);
        }

        $beratFloat = (float) $totalBerat;
        $persen = min(100, (int) round(($beratFloat / 1000) * 100));

        return [
            'label' => 'Akumulasi Menuju 1.000 kg',
            'status' => 'Terbuka',
            'jumlah_setoran' => $pendingSetoran->count(),
            'total_berat_kg' => $totalBerat,
            'persen' => $persen,
        ];
    }

    private function nasabahDashboard(User $user, array $periodeBerjalan): array
    {
        try {
            $summary = $this->bukuTabunganService->summary($user);
        } catch (\Throwable $e) {
            $summary = [
                'saldo_fix_total' => '0.00',
                'saldo_tertahan_pencairan' => '0.00',
                'saldo_tersedia' => '0.00',
                'menunggu_pengepulan' => [
                    'total_berat_kg' => '0.000',
                    'total_estimasi_nilai' => '0.00',
                ],
            ];
        }

        $activity = [];
        $nasabahId = $user->nasabah?->id;
        if ($nasabahId) {
            $recentSetoran = SetoranSampah::with('sandi')
                ->where('nasabah_id', $nasabahId)
                ->where('status', '!=', 'Void')
                ->orderByDesc('id')
                ->limit(2)
                ->get();

            foreach ($recentSetoran as $s) {
                $activity[] = [
                    'Setoran '.($s->sandi?->jenis ?? 'Sampah').' ('.$s->kode_nota.')',
                    number_format((float) $s->berat_kg, 3, ',', '.').' kg · Estimasi Rp '.number_format((float) $s->estimasi_nilai, 0, ',', '.').' (tidak mengikat)',
                    $s->status,
                ];
            }

            $recentPencairan = PengajuanPencairan::where('nasabah_id', $nasabahId)
                ->orderByDesc('id')
                ->limit(2)
                ->get();

            foreach ($recentPencairan as $p) {
                $activity[] = [
                    'Pencairan '.($p->no_pengajuan ?? ('PC-'.$p->id)),
                    'Rp '.number_format((float) $p->nominal, 0, ',', '.').' · '.$p->metode_pencairan,
                    $p->status,
                ];
            }
        }

        return [
            'title' => 'Dashboard Nasabah',
            'description' => 'Ringkasan saldo dan aktivitas tabungan Anda.',
            'metrics' => [
                ['Saldo Rupiah Fix', $this->rp($summary['saldo_fix_total']), 'Nilai yang sudah pasti'],
                ['Saldo Ditahan', $this->rp($summary['saldo_tertahan_pencairan']), 'Pengajuan belum selesai'],
                ['Saldo Tersedia', $this->rp($summary['saldo_tersedia']), 'Saldo Fix dikurangi saldo ditahan'],
                [
                    'Menunggu Pengepulan',
                    number_format((float) $summary['menunggu_pengepulan']['total_berat_kg'], 2, ',', '.').' kg',
                    'Estimasi, tidak mengikat: '.$this->rp($summary['menunggu_pengepulan']['total_estimasi_nilai']),
                ],
            ],
            'activity' => $activity,
            'periodeBerjalan' => $periodeBerjalan,
        ];
    }

    private function petugasDashboard(User $user, array $periodeBerjalan): array
    {
        $today = now()->toDateString();
        $todayQuery = SetoranSampah::where('petugas_id', $user->id)
            ->whereDate('tanggal_setor', $today)
            ->where('status', '!=', 'Void');

        $countToday = (clone $todayQuery)->count();
        $beratToday = (clone $todayQuery)->sum('berat_kg');
        $menungguCount = SetoranSampah::whereNull('periode_id')->where('status', 'Tercatat')->count();
        $periodeTerbentuk = PeriodePengepulan::whereIn('status', ['Terbentuk', 'Diajukan'])->count();

        $recent = SetoranSampah::with(['nasabah.user', 'sandi'])
            ->where('petugas_id', $user->id)
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $activity = $recent->map(fn ($s) => [
            $s->kode_nota.' · '.($s->nasabah?->user?->nama_lengkap ?? '-'),
            ($s->sandi?->jenis ?? '-').' · '.number_format((float) $s->berat_kg, 3, ',', '.').' kg',
            $s->status,
        ])->all();

        return [
            'title' => 'Dashboard Petugas Piket',
            'description' => 'Pantau pelayanan dan setoran yang Anda catat hari ini.',
            'metrics' => [
                ['Setoran Hari Ini', (string) $countToday, 'Transaksi berhasil dicatat'],
                ['Total Berat Hari Ini', number_format((float) $beratToday, 2, ',', '.').' kg', 'Akumulasi hari ini'],
                ['Menunggu Pengepulan', (string) $menungguCount, 'Setoran belum terkunci'],
                ['Periode Terbentuk', (string) $periodeTerbentuk, 'Menunggu proses Bendahara/Ketua'],
            ],
            'activity' => $activity,
            'periodeBerjalan' => $periodeBerjalan,
        ];
    }

    private function bendaharaDashboard(array $periodeBerjalan): array
    {
        $pendingReg = PendaftaranNasabah::where('status_pendaftaran', 'Menunggu Verifikasi')->count();
        $pendingPencairan = PengajuanPencairan::whereIn('status', ['Diajukan', 'Disetujui'])->count();
        $saldoKas = KasBss::hitungSaldo();
        $danaTabungan = DanaTabunganNasabah::first()?->total_dana ?? '0.00';

        $activity = [];
        foreach (PendaftaranNasabah::where('status_pendaftaran', 'Menunggu Verifikasi')->orderByDesc('id')->limit(2)->get() as $reg) {
            $activity[] = [
                'Verifikasi '.$reg->nama_lengkap,
                'Pendaftaran nasabah · '.$reg->metode_pembayaran,
                'Menunggu',
                '/portal/bendahara/pendaftaran',
            ];
        }
        foreach (PengajuanPencairan::with('nasabah.user')->whereIn('status', ['Diajukan', 'Disetujui'])->orderByDesc('id')->limit(2)->get() as $pc) {
            $activity[] = [
                'Pencairan '.($pc->no_pengajuan ?? ('PC-'.$pc->id)),
                ($pc->nasabah?->user?->nama_lengkap ?? '-').' · '.$this->rp($pc->nominal),
                $pc->status,
                '/portal/bendahara/pencairan',
            ];
        }

        return [
            'title' => 'Dashboard Bendahara',
            'description' => 'Tugas verifikasi dan ringkasan operasional yang perlu ditindaklanjuti.',
            'metrics' => [
                ['Pendaftaran', (string) $pendingReg, 'Menunggu verifikasi'],
                ['Akumulasi Berjalan', number_format((float) $periodeBerjalan['total_berat_kg'], 2, ',', '.').' kg', 'Menuju 1.000 kg otomatis'],
                ['Pencairan', (string) $pendingPencairan, 'Perlu ditindaklanjuti'],
                ['Saldo Kas BSS', $this->rp($saldoKas), 'Dana Tabungan: '.$this->rp($danaTabungan)],
            ],
            'activity' => $activity,
            'periodeBerjalan' => $periodeBerjalan,
        ];
    }

    private function adminDashboard(array $periodeBerjalan): array
    {
        $activeUsers = User::where('status_akun', 'Aktif')->count();
        $activeSandi = SandiSampah::where('is_active', true)->count();
        $inactiveSandi = SandiSampah::where('is_active', false)->count();
        $totalImport = LogImporKeanggotaan::count();
        $auditToday = AuditLog::whereDate('created_at', now()->toDateString())->count();

        $activity = AuditLog::with('user')
            ->orderByDesc('id')
            ->limit(4)
            ->get()
            ->map(fn ($log) => [
                $log->aksi,
                ($log->user?->nama_lengkap ?? 'Sistem').' · '.$log->nama_tabel,
                'Tercatat',
            ])->all();

        return [
            'title' => 'Dashboard Admin',
            'description' => 'Status master data, pengguna, impor, dan aktivitas administrasi.',
            'metrics' => [
                ['Pengguna Aktif', (string) $activeUsers, 'Seluruh peran'],
                ['Master Sandi', (string) ($activeSandi + $inactiveSandi), "{$activeSandi} aktif, {$inactiveSandi} nonaktif"],
                ['Riwayat Impor', (string) $totalImport, 'Log impor keanggotaan'],
                ['Aktivitas Hari Ini', (string) $auditToday, 'Perubahan tercatat'],
            ],
            'activity' => $activity,
            'periodeBerjalan' => $periodeBerjalan,
        ];
    }

    private function ketuaDashboard(array $periodeBerjalan): array
    {
        $menungguPengesahan = PeriodePengepulan::whereIn('status', ['Terbentuk', 'Diajukan'])->count();
        $bulanIniQuery = SetoranSampah::whereMonth('tanggal_setor', now()->month)
            ->whereYear('tanggal_setor', now()->year)
            ->where('status', '!=', 'Void');
        $setoranBulanIni = (clone $bulanIniQuery)->count();
        $beratBulanIni = (clone $bulanIniQuery)->sum('berat_kg');
        $saldoKas = KasBss::hitungSaldo();
        $periodeFinal = PeriodePengepulan::where('status', 'Final')->count();

        $activity = PeriodePengepulan::orderByDesc('id')
            ->limit(4)
            ->get()
            ->map(fn ($p) => [
                'Periode '.$p->kode_periode,
                number_format((float) $p->total_berat_kg, 2, ',', '.').' kg · Hak Nasabah '.$this->rp($p->total_hak_nasabah),
                $p->status,
            ])->all();

        return [
            'title' => 'Dashboard Ketua BSS',
            'description' => 'Periode menunggu pengesahan dan ringkasan pemantauan operasional.',
            'metrics' => [
                ['Menunggu Pengesahan', (string) $menungguPengesahan, 'Periode siap disahkan'],
                ['Setoran Bulan Ini', (string) $setoranBulanIni, number_format((float) $beratBulanIni, 2, ',', '.').' kg tercatat'],
                ['Posisi Kas BSS', $this->rp($saldoKas), 'Terpisah dari Dana Tabungan'],
                ['Periode Final', (string) $periodeFinal, 'Total periode selesai'],
            ],
            'activity' => $activity,
            'periodeBerjalan' => $periodeBerjalan,
        ];
    }

    private function rp(string|int|float $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}
