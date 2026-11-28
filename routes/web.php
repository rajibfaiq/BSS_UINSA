<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ImporKeanggotaanController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\KoreksiTabunganController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PencairanController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PeriodeController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\SandiController;
use App\Http\Controllers\SetoranController;
use Illuminate\Support\Facades\Route;

// ===== Halaman Publik =====
Route::get('/', fn () => view('bss'));

Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [AuthController::class, 'login']);
Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'showForgotForm']);
Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'sendOtp']);
Route::get('/reset-kata-sandi', [PasswordResetController::class, 'showResetForm']);
Route::post('/reset-kata-sandi', [PasswordResetController::class, 'resetPassword']);

Route::get('/daftar', [PendaftaranController::class, 'showForm']);
Route::post('/daftar', [PendaftaranController::class, 'store']);
Route::post('/daftar/cek-status', [PendaftaranController::class, 'cekStatus']);

Route::get('/harga-acuan', [PortalController::class, 'hargaAcuanPublic']);

Route::get('/{page}', fn () => view('bss'))
    ->whereIn('page', ['cara-daftar', 'profil', 'kontak']);

// ===== Portal & Operasi Terproteksi RBAC (FR-34 / NFR-01) =====
Route::middleware('auth')->group(function () {

    // Portal Views per Peran
    Route::get('/portal/{role}/{page}', [PortalController::class, 'show'])
        ->whereIn('role', ['nasabah', 'petugas', 'bendahara', 'admin', 'ketua'])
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

    // Nasabah
    Route::middleware('role:nasabah')->group(function () {
        Route::post('/portal/nasabah/profil', [PortalController::class, 'updateProfilNasabah']);
        Route::post('/pencairan/ajukan', [PencairanController::class, 'store']);
    });

    // Petugas Piket
    Route::middleware('role:petugas')->group(function () {
        Route::post('/setoran/simpan', [SetoranController::class, 'store']);
        Route::post('/setoran/{id}/void', [SetoranController::class, 'void']);
    });

    // Bendahara
    Route::middleware('role:bendahara')->group(function () {
        Route::post('/pendaftaran/{id}/verifikasi', [PendaftaranController::class, 'verify']);
        Route::post('/pendaftaran/{id}/tolak', [PendaftaranController::class, 'reject']);

        Route::post('/pencairan/{id}/setujui', [PencairanController::class, 'approve']);
        Route::post('/pencairan/{id}/tolak', [PencairanController::class, 'reject']);
        Route::post('/pencairan/cek-kode', [PencairanController::class, 'cekKode']);
        Route::post('/pencairan/serah-terima', [PencairanController::class, 'selesai']);
        Route::post('/pencairan/{id}/selesai', [PencairanController::class, 'selesai']);

        Route::post('/periode/{id}/nota', [PeriodeController::class, 'inputNota']);

        Route::post('/kas/simpan', [KasController::class, 'store']);
        Route::put('/kas/{id}', [KasController::class, 'update']);
        Route::delete('/kas/{id}', [KasController::class, 'destroy']);
        Route::post('/kas/{id}/penyesuaian', [KasController::class, 'penyesuaian']);
    });

    // Ketua BSS
    Route::middleware('role:ketua')->group(function () {
        Route::post('/periode/{id}/tarif', [PeriodeController::class, 'updateTarif']);
        Route::post('/periode/{id}/finalisasi', [PeriodeController::class, 'finalisasi']);
    });

    // Bendahara & Ketua BSS (Rekap & Laporan + Ekspor Excel/PDF)
    Route::middleware('role:bendahara,ketua')->group(function () {
        Route::get('/laporan/ekspor-excel', [LaporanController::class, 'exportExcel']);
        Route::get('/laporan/ekspor-pdf', [LaporanController::class, 'exportPdf']);
    });

    // Admin
    Route::middleware('role:admin')->group(function () {
        Route::post('/sandi/simpan', [SandiController::class, 'store']);
        Route::put('/sandi/{id}', [SandiController::class, 'update']);
        Route::delete('/sandi/{id}', [SandiController::class, 'destroy']);

        Route::post('/pengguna/simpan', [PenggunaController::class, 'store']);
        Route::put('/pengguna/{id}', [PenggunaController::class, 'update']);
        Route::post('/pengguna/{id}/nonaktifkan', [PenggunaController::class, 'deactivate']);
        Route::post('/pengguna/{id}/reset-password', [PenggunaController::class, 'resetPassword']);

        Route::post('/koreksi-tabungan/non-final/{setoranId}', [KoreksiTabunganController::class, 'koreksiNonFinal']);
        Route::post('/koreksi-tabungan/penyesuaian', [KoreksiTabunganController::class, 'penyesuaianKhusus']);

        Route::get('/impor/template', [ImporKeanggotaanController::class, 'downloadTemplate']);
        Route::post('/impor/preview', [ImporKeanggotaanController::class, 'preview']);
        Route::post('/impor/konfirmasi', [ImporKeanggotaanController::class, 'confirm']);
        Route::post('/impor/batal', [ImporKeanggotaanController::class, 'cancel']);
    });
});
