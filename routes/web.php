<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BukuTabunganController;
use App\Http\Controllers\ImporController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\KoreksiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PencairanController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PeriodeController;
use App\Http\Controllers\SandiController;
use App\Http\Controllers\SetoranController;
use Illuminate\Support\Facades\Route;

// ===== Halaman Publik & UI Prototipe =====
Route::get('/', function () {
    return view('bss');
});

Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [AuthController::class, 'login']);
Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

Route::get('/daftar', [PendaftaranController::class, 'showForm']);
Route::post('/daftar', [PendaftaranController::class, 'store']);

Route::post('/lupa-sandi/otp', [PasswordResetController::class, 'requestOtp']);
Route::post('/lupa-sandi/reset', [PasswordResetController::class, 'resetPassword']);

Route::get('/{page}', function () {
    return view('bss');
})->whereIn('page', ['cara-daftar', 'profil', 'harga-acuan', 'kontak']);

// ===== Operasi Backend Terintegrasi =====
Route::middleware('auth')->group(function () {
    // Pendaftaran (Bendahara)
    Route::middleware('role:bendahara')->group(function () {
        Route::post('/pendaftaran/{id}/verifikasi', [PendaftaranController::class, 'verify']);
        Route::post('/pendaftaran/{id}/tolak', [PendaftaranController::class, 'reject']);

        Route::post('/pencairan/{id}/setujui', [PencairanController::class, 'approve']);
        Route::post('/pencairan/{id}/tolak', [PencairanController::class, 'reject']);
        Route::post('/pencairan/cek-kode', [PencairanController::class, 'cekKode']);
        Route::post('/pencairan/{id}/selesai', [PencairanController::class, 'selesai']);

        Route::post('/kas/simpan', [KasController::class, 'store']);
        Route::put('/kas/{id}', [KasController::class, 'update']);
        Route::delete('/kas/{id}', [KasController::class, 'destroy']);

        Route::post('/periode/{id}/nota', [PeriodeController::class, 'inputNota']);
    });

    // Setoran Sampah (Petugas)
    Route::middleware('role:petugas_piket')->group(function () {
        Route::post('/setoran/simpan', [SetoranController::class, 'store']);
        Route::post('/setoran/{id}/void', [SetoranController::class, 'void']);
    });

    // Pencairan & Buku Tabungan Digital (Nasabah)
    Route::middleware('role:nasabah')->group(function () {
        Route::post('/pencairan/ajukan', [PencairanController::class, 'store']);
        Route::get('/buku-tabungan', [BukuTabunganController::class, 'nasabahIndex']);
    });

    // Sandi Sampah, Pengguna, Koreksi & Impor (Admin)
    Route::middleware('role:admin')->group(function () {
        Route::post('/sandi/simpan', [SandiController::class, 'store']);
        Route::put('/sandi/{id}', [SandiController::class, 'update']);
        Route::delete('/sandi/{id}', [SandiController::class, 'destroy']);

        Route::post('/pengguna/simpan', [PenggunaController::class, 'store']);
        Route::put('/pengguna/{id}', [PenggunaController::class, 'update']);
        Route::post('/pengguna/{id}/nonaktifkan', [PenggunaController::class, 'deactivate']);
        Route::post('/pengguna/{id}/reset-password', [PenggunaController::class, 'resetPassword']);

        Route::post('/koreksi-tabungan', [KoreksiController::class, 'store']);
        Route::post('/impor-keanggotaan/pratinjau', [ImporController::class, 'preview']);
        Route::post('/impor-keanggotaan/konfirmasi', [ImporController::class, 'confirm']);
    });

    // Tarif Margin & Finalisasi Periode (Khusus Ketua BSS - PER-03, PER-04)
    Route::middleware('role:ketua')->group(function () {
        Route::post('/periode/{id}/tarif', [PeriodeController::class, 'updateTarif']);
        Route::post('/periode/{id}/finalisasi', [PeriodeController::class, 'finalisasi']);
    });

    // Laporan Keuangan (Ketua & Bendahara)
    Route::middleware('role:ketua,bendahara')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index']);
        Route::get('/laporan/ekspor', [LaporanController::class, 'export']);
    });

    // Pemantauan Dana Tabungan Nasabah (Bendahara, Admin, Ketua)
    Route::middleware('role:bendahara,admin,ketua')->group(function () {
        Route::get('/dana-tabungan', [BukuTabunganController::class, 'danaTabunganIndex']);
        Route::get('/dana-tabungan/{nasabahId}', [BukuTabunganController::class, 'danaTabunganShow']);
    });

    // Master Sandi & Harga (Seluruh Pengguna Login - FR-20)
    Route::middleware('role:nasabah,petugas_piket,bendahara,admin,ketua')->group(function () {
        Route::get('/sandi', [SandiController::class, 'index']);
    });

    // Audit Log (Admin & Ketua)
    Route::middleware('role:admin,ketua')->group(function () {
        Route::get('/audit', [AuditController::class, 'index']);
    });
});

// ===== Portal Role UI View =====
Route::middleware('auth')->get('/portal/petugas/{page}', function (string $page) {
    return redirect("/portal/petugas_piket/{$page}");
});

Route::middleware('auth')->get('/portal/{role}/{page}', function (\Illuminate\Http\Request $request, string $role, string $page) {
    $user = $request->user();

    if ($user->status_akun !== 'Aktif' || $user->role !== $role) {
        abort(403, 'Akses tidak diizinkan.');
    }

    $viewData = [];

    if ($page === 'dashboard') {
        $viewData['dashboardLive'] = app(\App\Services\DashboardService::class)->forUser($user);
    }

    if ($page === 'harga-acuan') {
        $q = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $sandiQuery = \App\Models\SandiSampah::orderBy('kode');
        if ($role !== 'admin') {
            $sandiQuery->where('is_active', true);
        }
        if ($q !== '') {
            $sandiQuery->where(function ($sub) use ($q) {
                $sub->where('kode', 'like', "%{$q}%")
                    ->orWhere('jenis', 'like', "%{$q}%");
            });
        }
        if ($kategori !== '') {
            $sandiQuery->where('kategori', $kategori);
        }
        $viewData['sandiList'] = $sandiQuery->get();
    }

    if ($role === 'nasabah' && $page === 'buku-tabungan') {
        $bukuTabService = app(\App\Services\BukuTabunganService::class);
        try {
            $viewData['nasabahSummary'] = $bukuTabService->summary($user);
            $viewData['menungguList'] = $bukuTabService->menungguPengepulan($user, 20);
            $viewData['mutasiResult'] = $bukuTabService->riwayat(
                $user,
                [
                    'q' => $request->query('q'),
                    'kategori' => $request->query('kategori'),
                ],
                20
            );
        } catch (\Throwable $e) {
            $viewData['nasabahSummary'] = null;
            $viewData['menungguList'] = collect();
            $viewData['mutasiResult'] = ['paginator' => collect(), 'empty_reason' => 'Data belum tersedia.'];
        }
    }

    if ($role === 'nasabah' && $page === 'profil') {
        $viewData['profilUser'] = $user->load('nasabah');
    }

    // Bendahara: halaman pencairan — data nyata
    if ($role === 'bendahara' && $page === 'pencairan') {
        $viewData['pencairanList'] = app(\App\Services\PencairanService::class)->listAll(
            $request->query('status'),
            $request->query('q'),
            25
        );
    }

    // Nasabah: halaman pencairan — saldo + riwayat nyata
    if ($role === 'nasabah' && $page === 'pencairan') {
        $bukuTabService = app(\App\Services\BukuTabunganService::class);
        try {
            $viewData['nasabahSummary'] = $bukuTabService->summary($user);
        } catch (\Throwable $e) {
            $viewData['nasabahSummary'] = null;
        }
        try {
            $viewData['riwayatPencairan'] = app(\App\Services\PencairanService::class)->listForNasabah($user, 10);
        } catch (\Throwable $e) {
            $viewData['riwayatPencairan'] = collect();
        }
    }

    // Petugas Piket: halaman input setoran — daftar sandi aktif & nasabah aktif dari DB
    if ($role === 'petugas_piket' && $page === 'input-setoran') {
        $viewData['sandiList'] = \App\Models\SandiSampah::where('is_active', true)
            ->orderBy('kode')
            ->get(['id', 'kode', 'jenis', 'kategori', 'harga_acuan']);
        $viewData['nasabahList'] = \App\Models\Nasabah::with('user')
            ->whereHas('user', fn ($q) => $q->where('status_akun', 'Aktif'))
            ->orderByDesc('id')
            ->get();
    }

    if ($role === 'petugas_piket' && $page === 'riwayat-setoran') {
        $viewData['riwayatSetoran'] = \App\Models\SetoranSampah::with(['nasabah.user', 'sandi', 'periode'])
            ->where('petugas_id', $user->id)
            ->orderByDesc('id')
            ->paginate(25);
    }

    if ($role === 'bendahara' && $page === 'pendaftaran') {
        $viewData['pendaftaranList'] = \App\Models\PendaftaranNasabah::orderByDesc('id')->paginate(25);
    }

    if (($role === 'bendahara' && $page === 'periode') || ($role === 'ketua' && $page === 'pengesahan')) {
        $viewData['periodeList'] = \App\Models\PeriodePengepulan::with(['tarifSandis.sandi', 'difinalisasiOleh'])
            ->orderByDesc('id')
            ->paginate(20);
        $viewData['akumulasiBerjalan'] = app(\App\Services\PeriodeService::class)->currentAccumulation();
    }

    if (in_array($role, ['bendahara', 'ketua', 'admin'], true) && $page === 'buku-tabungan') {
        $danaService = app(\App\Services\DanaTabunganService::class);
        $viewData['danaTabunganSummary'] = $danaService->summary();
        $viewData['nasabahTabunganList'] = $danaService->listNasabah($request->query('q'), 25);
        $viewData['mutasiDanaList'] = $danaService->listMutasi(null, null, 15);
        if ($role === 'admin') {
            $viewData['periodeFinalList'] = \App\Models\PeriodePengepulan::where('status', 'Final')
                ->orderByDesc('id')
                ->get(['id', 'kode_periode']);
        }
    }

    if (($role === 'bendahara' && $page === 'kas') || ($role === 'ketua' && $page === 'buku-kas')) {
        $viewData['kasSaldo'] = app(\App\Services\KasService::class)->currentSaldo();
        $viewData['kasTotalMasuk'] = \App\Models\KasBss::where('jenis_arus', 'Pemasukan')->sum('nominal');
        $viewData['kasTotalKeluar'] = \App\Models\KasBss::where('jenis_arus', 'Pengeluaran')->sum('nominal');
        $viewData['kasTransaksi'] = \App\Models\KasBss::with('dicatatOleh')
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->paginate(25);
    }

    if ($role === 'admin' && $page === 'pengguna') {
        $viewData['penggunaList'] = \App\Models\User::with('nasabah')
            ->orderBy('nama_lengkap')
            ->paginate(25);
    }

    if (in_array($role, ['admin', 'ketua'], true) && $page === 'audit') {
        $viewData['auditList'] = \App\Models\AuditLog::with('user')
            ->orderByDesc('id')
            ->paginate(25);
    }

    if (in_array($role, ['bendahara', 'ketua'], true) && $page === 'laporan') {
        $selectedPeriodeId = $request->query('periode_id') ? (int) $request->query('periode_id') : null;
        $laporanService = app(\App\Services\LaporanService::class);
        $viewData['periodeListAll'] = \App\Models\PeriodePengepulan::orderByDesc('id')->get(['id', 'kode_periode', 'status']);
        $viewData['laporanData'] = $laporanService->rekap($selectedPeriodeId);
        $viewData['saldoTabunganReport'] = $laporanService->saldoTabungan($selectedPeriodeId);
    }

    return view('bss', $viewData);
})->whereIn('role', ['nasabah', 'petugas_piket', 'bendahara', 'admin', 'ketua'])
    ->whereIn('page', [
        'dashboard',
        'buku-tabungan',
        'pencairan',
        'harga-acuan',
        'profil',
        'input-setoran',
        'riwayat-setoran',
        'pendaftaran',
        'periode',
        'kas',
        'impor',
        'laporan',
        'pengguna',
        'audit',
        'pengesahan',
        'buku-kas',
    ]);
