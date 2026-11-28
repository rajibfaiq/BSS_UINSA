<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\KasBss;
use App\Models\KoreksiTabungan;
use App\Models\LogImporKeanggotaan;
use App\Models\Nasabah;
use App\Models\PendaftaranNasabah;
use App\Models\PengajuanPencairan;
use App\Models\PeriodePengepulan;
use App\Models\RiwayatDanaTabungan;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use App\Models\User;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    public function hargaAcuanPublic(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $kategori = trim((string) $request->input('kategori', ''));

        $sandis = SandiSampah::aktif()
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('kode', 'like', "%{$q}%")
                    ->orWhere('jenis', 'like', "%{$q}%")
                    ->orWhere('kategori', 'like', "%{$q}%");
            }))
            ->when($kategori !== '', fn ($query) => $query->where('kategori', $kategori))
            ->orderBy('kode')
            ->get();

        return view('bss-prototype', ['publicSandis' => $sandis]);
    }

    public function updateProfilNasabah(Request $request)
    {
        $user = auth()->user();
        $nasabah = Nasabah::where('user_id', $user->id)->firstOrFail();

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'no_hp'        => ['required', 'string', 'max:25'],
            'alamat'       => ['nullable', 'string', 'max:500'],
        ]);

        $user->update(['nama_lengkap' => $data['nama_lengkap']]);
        $nasabah->update([
            'no_hp'  => $data['no_hp'],
            'alamat' => $data['alamat'] ?? $nasabah->alamat,
        ]);

        AuditLog::catat($user, 'Perbarui profil nasabah', 'nasabah', $nasabah->id);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function show(Request $request, string $role, string $page)
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole($role)) {
            abort(403, 'Akses ditolak: Anda tidak berwenang mengakses portal peran ini.');
        }

        $q = trim((string) $request->input('q', ''));
        $kategori = trim((string) $request->input('kategori', ''));
        $statusFilter = trim((string) $request->input('status', ''));

        $periodeBerjalan = PeriodePengepulan::where('status', 'Berjalan')->first();
        $pendaftaranMenungguCount = PendaftaranNasabah::where('status_pendaftaran', 'Menunggu Verifikasi')->count();

        $viewData = [
            'roleKey'                  => $role,
            'page'                     => $page,
            'currentUser'              => $user,
            'q'                        => $q,
            'kategori'                 => $kategori,
            'statusFilter'             => $statusFilter,
            'periodeBerjalan'          => $periodeBerjalan,
            'pendaftaranMenungguCount' => $pendaftaranMenungguCount,
        ];

        // ===== Shared page: Sandi dan Harga (FR-20) =====
        if ($page === 'harga-acuan') {
            $sandisQuery = SandiSampah::query()
                ->when($role !== 'admin', fn ($qr) => $qr->where('is_active', true))
                ->when($q !== '', fn ($qr) => $qr->where(function ($sub) use ($q) {
                    $sub->where('kode', 'like', "%{$q}%")
                        ->orWhere('jenis', 'like', "%{$q}%")
                        ->orWhere('kategori', 'like', "%{$q}%");
                }))
                ->when($kategori !== '', fn ($qr) => $qr->where('kategori', $kategori))
                ->orderBy('kode');

            $viewData['sandis'] = $sandisQuery->get();
            return view('bss-prototype', $viewData);
        }

        // ===== Shared page: Audit Log (Admin & Ketua) =====
        if ($page === 'audit') {
            if (! in_array($role, ['admin', 'ketua'], true)) {
                abort(403);
            }
            $viewData['auditLogs'] = AuditLog::with('user')
                ->when($q !== '', fn ($qr) => $qr->where(function ($sub) use ($q) {
                    $sub->where('aksi', 'like', "%{$q}%")
                        ->orWhere('nama_tabel', 'like', "%{$q}%")
                        ->orWhere('alasan', 'like', "%{$q}%");
                }))
                ->orderByDesc('id')
                ->limit(100)
                ->get();
            return view('bss-prototype', $viewData);
        }

        // ===== Shared page: Rekap & Laporan (Bendahara & Ketua) =====
        if ($page === 'laporan') {
            if (! in_array($role, ['bendahara', 'ketua'], true)) {
                abort(403);
            }
            $periodeId = $request->filled('periode_id') ? (int) $request->input('periode_id') : null;
            $sumber = $request->input('sumber_dana') ?: null;
            $viewData['report'] = LaporanController::buildReportData($periodeId, $kategori ?: null, $sumber);
            return view('bss-prototype', $viewData);
        }

        // ===== Role-specific data =====
        switch ($role) {
            case 'nasabah':
                $nasabah = Nasabah::with('bukuTabungan')->where('user_id', $user->id)->firstOrFail();
                $buku = $nasabah->bukuTabungan;
                $setoranMenunggu = SetoranSampah::with(['sandi', 'periode'])
                    ->where('nasabah_id', $nasabah->id)
                    ->whereIn('status', ['Tercatat', 'Terkunci'])
                    ->orderByDesc('tanggal_setor')
                    ->get();

                $viewData['nasabah'] = $nasabah;
                $viewData['buku'] = $buku;
                $viewData['setoranMenunggu'] = $setoranMenunggu;
                $viewData['menungguKg'] = round((float) $setoranMenunggu->sum('berat_kg'), 3);
                $viewData['menungguEstimasi'] = round((float) $setoranMenunggu->sum('estimasi_nilai'), 2);

                if ($page === 'dashboard') {
                    $viewData['recentSetorans'] = SetoranSampah::with('sandi')
                        ->where('nasabah_id', $nasabah->id)
                        ->orderByDesc('id')->limit(5)->get();
                    $viewData['recentPencairans'] = PengajuanPencairan::where('nasabah_id', $nasabah->id)
                        ->orderByDesc('id')->limit(3)->get();
                } elseif ($page === 'buku-tabungan') {
                    $allCount = SetoranSampah::where('nasabah_id', $nasabah->id)->count()
                        + PengajuanPencairan::where('nasabah_id', $nasabah->id)->where('status', 'Selesai')->count()
                        + KoreksiTabungan::where('nasabah_id', $nasabah->id)->count();

                    // Filter setoran milik nasabah sendiri (FR-09, FR-10, BR-15)
                    $setorans = SetoranSampah::with(['sandi', 'periode'])
                        ->where('nasabah_id', $nasabah->id)
                        ->when($q !== '', fn ($qr) => $qr->where(function ($sub) use ($q) {
                            $sub->where('kode_nota', 'like', "%{$q}%")
                                ->orWhereHas('sandi', fn ($sq) => $sq->where('kode', 'like', "%{$q}%")
                                    ->orWhere('jenis', 'like', "%{$q}%")
                                    ->orWhere('kategori', 'like', "%{$q}%"));
                        }))
                        ->when($kategori !== '', fn ($qr) => $qr->whereHas('sandi', fn ($sq) => $sq->where('kategori', $kategori)))
                        ->when($statusFilter !== '', fn ($qr) => $qr->where('status', $statusFilter))
                        ->orderBy('tanggal_setor')
                        ->orderBy('id')
                        ->get();

                    // Susun mutasi (Tanggal, Sandi & Berat, Debet, Kredit, Saldo berjalan)
                    $entries = [];
                    foreach ($setorans as $s) {
                        $isFinal = $s->nilai_fix !== null;
                        $harga = $isFinal ? (float) $s->harga_fix_snapshot : (float) $s->harga_acuan_snapshot;
                        $entries[] = [
                            'sort_at'       => $s->tanggal_setor?->timestamp ?? 0,
                            'sort_id'       => $s->id,
                            'kode_nota'     => $s->kode_nota,
                            'tanggal'       => $s->tanggal_setor?->format('d M Y') ?? '-',
                            'sandi_berat'   => ($s->sandi?->kode ?? '-') . ' (' . ($s->sandi?->jenis ?? '-') . ') / '
                                . number_format((float) $s->berat_kg, 3, ',', '.') . ' × Rp ' . number_format($harga, 0, ',', '.'),
                            'kategori'      => $s->sandi?->kategori ?? '-',
                            'status'        => $s->status,
                            'is_estimasi'   => ! $isFinal && $s->status !== 'Void',
                            'estimasi'      => (float) $s->estimasi_nilai,
                            'debet'         => 0.0,
                            'kredit'        => $isFinal ? (float) $s->nilai_fix : 0.0,
                        ];
                    }

                    if ($kategori === '' && ($statusFilter === '' || $statusFilter === 'Selesai')) {
                        $pencairans = PengajuanPencairan::where('nasabah_id', $nasabah->id)
                            ->where('status', 'Selesai')
                            ->when($q !== '', fn ($qr) => $qr->where('kode_pengajuan', 'like', "%{$q}%"))
                            ->get();
                        foreach ($pencairans as $p) {
                            $entries[] = [
                                'sort_at'     => $p->selesai_at?->timestamp ?? 0,
                                'sort_id'     => 1000000 + $p->id,
                                'kode_nota'   => $p->kode_pengajuan ?? "PC-{$p->id}",
                                'tanggal'     => $p->selesai_at?->format('d M Y') ?? '-',
                                'sandi_berat' => 'Pencairan Saldo (' . ($p->metode ?? 'Tunai') . ')',
                                'kategori'    => 'Pencairan',
                                'status'      => 'Selesai',
                                'is_estimasi' => false,
                                'estimasi'    => 0.0,
                                'debet'       => (float) $p->nominal,
                                'kredit'      => 0.0,
                            ];
                        }
                    }

                    if ($kategori === '' && $statusFilter === '') {
                        $koreksis = KoreksiTabungan::where('nasabah_id', $nasabah->id)
                            ->where('nominal_selisih', '!=', 0)
                            ->when($q !== '', fn ($qr) => $qr->where('alasan', 'like', "%{$q}%"))
                            ->get();
                        foreach ($koreksis as $k) {
                            $sel = (float) $k->nominal_selisih;
                            $entries[] = [
                                'sort_at'     => $k->created_at?->timestamp ?? 0,
                                'sort_id'     => 2000000 + $k->id,
                                'kode_nota'   => 'KOR-' . $k->id,
                                'tanggal'     => $k->created_at?->format('d M Y') ?? '-',
                                'sandi_berat' => $k->jenis_koreksi . ': ' . $k->alasan,
                                'kategori'    => 'Koreksi',
                                'status'      => 'Audit',
                                'is_estimasi' => false,
                                'estimasi'    => 0.0,
                                'debet'       => $sel < 0 ? abs($sel) : 0.0,
                                'kredit'      => $sel > 0 ? $sel : 0.0,
                            ];
                        }
                    }

                    usort($entries, fn ($a, $b) => [$a['sort_at'], $a['sort_id']] <=> [$b['sort_at'], $b['sort_id']]);

                    $running = 0.0;
                    foreach ($entries as &$row) {
                        $running = round($running + $row['kredit'] - $row['debet'], 2);
                        $row['saldo_berjalan'] = $running;
                    }
                    unset($row);

                    $viewData['mutasiRows'] = array_reverse($entries);
                    $viewData['hasAnyHistory'] = $allCount > 0;
                    $viewData['isFiltered'] = ($q !== '' || $kategori !== '' || $statusFilter !== '');
                } elseif ($page === 'pencairan') {
                    $viewData['pencairans'] = PengajuanPencairan::where('nasabah_id', $nasabah->id)
                        ->orderByDesc('id')
                        ->get();
                }
                break;

            case 'petugas':
                if ($page === 'dashboard') {
                    $viewData['setoranHariIni'] = SetoranSampah::where('petugas_id', $user->id)
                        ->whereDate('tanggal_setor', today())->where('status', '!=', 'Void')->count();
                    $viewData['totalBeratHariIni'] = round((float) SetoranSampah::where('petugas_id', $user->id)
                        ->whereDate('tanggal_setor', today())->where('status', '!=', 'Void')->sum('berat_kg'), 3);
                    $viewData['menungguPengepulan'] = SetoranSampah::where('petugas_id', $user->id)
                        ->where('status', 'Tercatat')->count();
                    $viewData['recentSetorans'] = SetoranSampah::with(['nasabah.user', 'sandi'])
                        ->where('petugas_id', $user->id)
                        ->orderByDesc('id')->limit(6)->get();
                } elseif ($page === 'input-setoran') {
                    // Hanya nasabah berstatus Aktif (FR-05)
                    $viewData['nasabahsAktif'] = Nasabah::with('user')
                        ->whereHas('user', fn ($qr) => $qr->where('status_akun', 'Aktif'))
                        ->orderBy('no_rekening')
                        ->get();
                    $viewData['sandisAktif'] = SandiSampah::aktif()->orderBy('kode')->get();
                } elseif ($page === 'riwayat-setoran') {
                    $viewData['setorans'] = SetoranSampah::with(['nasabah.user', 'sandi', 'periode'])
                        ->when($q !== '', fn ($qr) => $qr->where(function ($sub) use ($q) {
                            $sub->where('kode_nota', 'like', "%{$q}%")
                                ->orWhereHas('nasabah.user', fn ($uq) => $uq->where('nama_lengkap', 'like', "%{$q}%"))
                                ->orWhereHas('nasabah', fn ($nq) => $nq->where('no_rekening', 'like', "%{$q}%"));
                        }))
                        ->when($statusFilter !== '', fn ($qr) => $qr->where('status', $statusFilter))
                        ->orderByDesc('id')
                        ->get();
                }
                break;

            case 'bendahara':
                $viewData['saldoKas'] = KasBss::hitungSaldo();
                $viewData['totalDanaTabungan'] = (float) DanaTabunganNasabah::current()->total_dana;

                if ($page === 'dashboard') {
                    $viewData['pencairanMenungguCount'] = PengajuanPencairan::where('status', 'Diajukan')->count();
                    $viewData['recentPendaftarans'] = PendaftaranNasabah::where('status_pendaftaran', 'Menunggu Verifikasi')
                        ->orderByDesc('id')->limit(3)->get();
                    $viewData['recentPencairans'] = PengajuanPencairan::with('nasabah.user')
                        ->whereIn('status', ['Diajukan', 'Disetujui'])
                        ->orderByDesc('id')->limit(3)->get();
                } elseif ($page === 'pendaftaran') {
                    $viewData['pendaftarans'] = PendaftaranNasabah::with('verifikator')
                        ->when($q !== '', fn ($qr) => $qr->where(function ($sub) use ($q) {
                            $sub->where('nama_lengkap', 'like', "%{$q}%")
                                ->orWhere('email', 'like', "%{$q}%")
                                ->orWhere('nim_nip_identitas', 'like', "%{$q}%");
                        }))
                        ->when($statusFilter !== '', fn ($qr) => $qr->where('status_pendaftaran', $statusFilter))
                        ->orderByDesc('id')
                        ->get();
                } elseif ($page === 'periode') {
                    $viewData['periodes'] = PeriodePengepulan::with(['tarifSandis.sandi', 'setorans.nasabah.user', 'setorans.sandi', 'difinalisasiOleh', 'notaDiinputOleh'])
                        ->when($q !== '', fn ($qr) => $qr->where('kode_periode', 'like', "%{$q}%"))
                        ->orderByDesc('id')
                        ->get();
                } elseif ($page === 'pencairan') {
                    $viewData['pencairans'] = PengajuanPencairan::with(['nasabah.user', 'nasabah.bukuTabungan', 'diprosesOleh'])
                        ->when($q !== '', fn ($qr) => $qr->where(function ($sub) use ($q) {
                            $sub->where('kode_pengajuan', 'like', "%{$q}%")
                                ->orWhereHas('nasabah.user', fn ($uq) => $uq->where('nama_lengkap', 'like', "%{$q}%"));
                        }))
                        ->when($statusFilter !== '', fn ($qr) => $qr->where('status', $statusFilter))
                        ->orderByDesc('id')
                        ->get();
                } elseif ($page === 'buku-tabungan') {
                    $viewData['nasabahs'] = Nasabah::with(['user', 'bukuTabungan'])
                        ->when($q !== '', fn ($qr) => $qr->where(function ($sub) use ($q) {
                            $sub->where('no_rekening', 'like', "%{$q}%")
                                ->orWhereHas('user', fn ($uq) => $uq->where('nama_lengkap', 'like', "%{$q}%"));
                        }))
                        ->orderBy('no_rekening')
                        ->get();
                    $selectedNasabahId = $request->filled('nasabah_id') ? (int) $request->input('nasabah_id') : null;
                    $viewData['selectedNasabah'] = $selectedNasabahId
                        ? Nasabah::with(['user', 'bukuTabungan'])->find($selectedNasabahId)
                        : null;
                    $viewData['riwayatDana'] = $selectedNasabahId
                        ? RiwayatDanaTabungan::where('nasabah_id', $selectedNasabahId)->orderByDesc('id')->get()
                        : RiwayatDanaTabungan::with('nasabah.user')->orderByDesc('id')->limit(30)->get();
                } elseif ($page === 'kas') {
                    $kasList = KasBss::with('dicatatOleh')
                        ->when($q !== '', fn ($qr) => $qr->where(function ($sub) use ($q) {
                            $sub->where('keterangan', 'like', "%{$q}%")
                                ->orWhere('kategori_kas', 'like', "%{$q}%");
                        }))
                        ->orderByDesc('tanggal_transaksi')
                        ->orderByDesc('id')
                        ->get();
                    $viewData['kasList'] = $kasList;
                    $viewData['totalPemasukan'] = round((float) KasBss::where('jenis_arus', 'Pemasukan')->sum('nominal'), 2);
                    $viewData['totalPengeluaran'] = round((float) KasBss::where('jenis_arus', 'Pengeluaran')->sum('nominal'), 2);
                }
                break;

            case 'admin':
                if ($page === 'dashboard') {
                    $viewData['penggunaAktifCount'] = User::where('status_akun', 'Aktif')->count();
                    $viewData['masterSandiCount'] = SandiSampah::count();
                    $viewData['sandiAktifCount'] = SandiSampah::aktif()->count();
                    $viewData['imporCount'] = LogImporKeanggotaan::count();
                    $viewData['aktivitasHariIni'] = AuditLog::whereDate('created_at', today())->count();
                    $viewData['recentAudits'] = AuditLog::with('user')->orderByDesc('id')->limit(5)->get();
                } elseif ($page === 'pengguna') {
                    $viewData['users'] = User::with('nasabah')
                        ->when($q !== '', fn ($qr) => $qr->where(function ($sub) use ($q) {
                            $sub->where('nama_lengkap', 'like', "%{$q}%")
                                ->orWhere('email', 'like', "%{$q}%");
                        }))
                        ->when($statusFilter !== '', fn ($qr) => $qr->where('status_akun', $statusFilter))
                        ->orderBy('nama_lengkap')
                        ->get();
                } elseif ($page === 'buku-tabungan') {
                    $viewData['nasabahs'] = Nasabah::with(['user', 'bukuTabungan'])
                        ->when($q !== '', fn ($qr) => $qr->where(function ($sub) use ($q) {
                            $sub->where('no_rekening', 'like', "%{$q}%")
                                ->orWhereHas('user', fn ($uq) => $uq->where('nama_lengkap', 'like', "%{$q}%"));
                        }))
                        ->orderBy('no_rekening')
                        ->get();
                    $selectedNasabahId = $request->filled('nasabah_id')
                        ? (int) $request->input('nasabah_id')
                        : ($viewData['nasabahs']->first()?->id);
                    $viewData['selectedNasabah'] = $selectedNasabahId
                        ? Nasabah::with(['user', 'bukuTabungan'])->find($selectedNasabahId)
                        : null;
                    $viewData['selectedSetorans'] = $selectedNasabahId
                        ? SetoranSampah::with(['sandi', 'periode'])->where('nasabah_id', $selectedNasabahId)->orderByDesc('id')->get()
                        : collect();
                    $viewData['selectedKoreksis'] = $selectedNasabahId
                        ? KoreksiTabungan::with(['dibuatOleh', 'setoranAsal', 'periodeAsal'])->where('nasabah_id', $selectedNasabahId)->orderByDesc('id')->get()
                        : collect();
                    $viewData['sandisAll'] = SandiSampah::orderBy('kode')->get();
                    $viewData['periodesFinal'] = PeriodePengepulan::where('status', 'Final')->orderByDesc('id')->get();
                } elseif ($page === 'impor') {
                    $viewData['imporPreview'] = session('impor_preview');
                    $viewData['imporLogs'] = LogImporKeanggotaan::with('diimporOleh')->orderByDesc('id')->limit(20)->get();
                }
                break;

            case 'ketua':
                $viewData['saldoKas'] = KasBss::hitungSaldo();
                $viewData['totalDanaTabungan'] = (float) DanaTabunganNasabah::current()->total_dana;

                if ($page === 'dashboard') {
                    $viewData['menungguPengesahan'] = PeriodePengepulan::whereIn('status', ['Terbentuk', 'Diajukan'])->count();
                    $viewData['setoranBulanIni'] = SetoranSampah::whereMonth('tanggal_setor', now()->month)->where('status', '!=', 'Void')->count();
                    $viewData['beratBulanIni'] = round((float) SetoranSampah::whereMonth('tanggal_setor', now()->month)->where('status', '!=', 'Void')->sum('berat_kg'), 3);
                    $viewData['periodeFinalCount'] = PeriodePengepulan::where('status', 'Final')->count();
                    $viewData['pendingPeriodes'] = PeriodePengepulan::whereIn('status', ['Terbentuk', 'Diajukan'])->orderByDesc('id')->limit(5)->get();
                } elseif ($page === 'pengesahan') {
                    $viewData['periodes'] = PeriodePengepulan::with(['tarifSandis.sandi', 'setorans.nasabah.user', 'setorans.sandi', 'difinalisasiOleh', 'notaDiinputOleh'])
                        ->when($q !== '', fn ($qr) => $qr->where('kode_periode', 'like', "%{$q}%"))
                        ->orderByDesc('id')
                        ->get();
                } elseif ($page === 'buku-tabungan') {
                    $viewData['nasabahs'] = Nasabah::with(['user', 'bukuTabungan'])
                        ->when($q !== '', fn ($qr) => $qr->where(function ($sub) use ($q) {
                            $sub->where('no_rekening', 'like', "%{$q}%")
                                ->orWhereHas('user', fn ($uq) => $uq->where('nama_lengkap', 'like', "%{$q}%"));
                        }))
                        ->orderBy('no_rekening')
                        ->get();
                    $selectedNasabahId = $request->filled('nasabah_id') ? (int) $request->input('nasabah_id') : null;
                    $viewData['selectedNasabah'] = $selectedNasabahId
                        ? Nasabah::with(['user', 'bukuTabungan'])->find($selectedNasabahId)
                        : null;
                    $viewData['riwayatDana'] = $selectedNasabahId
                        ? RiwayatDanaTabungan::where('nasabah_id', $selectedNasabahId)->orderByDesc('id')->get()
                        : RiwayatDanaTabungan::with('nasabah.user')->orderByDesc('id')->limit(30)->get();
                } elseif ($page === 'buku-kas') {
                    $viewData['kasList'] = KasBss::with('dicatatOleh')
                        ->when($q !== '', fn ($qr) => $qr->where(function ($sub) use ($q) {
                            $sub->where('keterangan', 'like', "%{$q}%")
                                ->orWhere('kategori_kas', 'like', "%{$q}%");
                        }))
                        ->orderByDesc('tanggal_transaksi')
                        ->orderByDesc('id')
                        ->get();
                    $viewData['totalPemasukan'] = round((float) KasBss::where('jenis_arus', 'Pemasukan')->sum('nominal'), 2);
                    $viewData['totalPengeluaran'] = round((float) KasBss::where('jenis_arus', 'Pengeluaran')->sum('nominal'), 2);
                }
                break;
        }

        return view('bss-prototype', $viewData);
    }
}
