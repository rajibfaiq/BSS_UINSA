<?php

namespace Tests\Feature\Audit;

use App\Models\BukuTabungan;
use App\Models\User;
use App\Services\BukuTabunganService;
use App\Services\LaporanService;
use App\Services\PencairanService;
use App\Services\PeriodeService;
use App\Services\SandiService;
use App\Services\SetoranService;
use App\Services\UserManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LaporanMutasiSaldoFixTest extends TestCase
{
    use RefreshDatabase;

    public function test_saldo_akhir_mutasi_saldo_fix_sama_dengan_saldo_fix_per_nasabah(): void
    {
        $admin = User::create([
            'nama_lengkap' => 'Admin Lap',
            'email' => 'admin.lap@audit.test',
            'password_hash' => Hash::make('password123'),
            'role' => 'admin',
            'status_akun' => 'Aktif',
        ]);
        $petugas = User::create([
            'nama_lengkap' => 'Petugas Lap',
            'email' => 'petugas.lap@audit.test',
            'password_hash' => Hash::make('password123'),
            'role' => 'petugas_piket',
            'status_akun' => 'Aktif',
        ]);
        $ketua = User::create([
            'nama_lengkap' => 'Ketua Lap',
            'email' => 'ketua.lap@audit.test',
            'password_hash' => Hash::make('password123'),
            'role' => 'ketua',
            'status_akun' => 'Aktif',
        ]);
        $bendahara = User::create([
            'nama_lengkap' => 'Bendahara Lap',
            'email' => 'bendahara.lap@audit.test',
            'password_hash' => Hash::make('password123'),
            'role' => 'bendahara',
            'status_akun' => 'Aktif',
        ]);

        $sandi = app(SandiService::class)->create([
            'kode' => 'A1',
            'jenis' => 'Kardus',
            'kategori' => 'Kertas',
            'harga_acuan' => '1000',
            'is_active' => true,
        ], $admin);

        $userA = app(UserManagementService::class)->create([
            'nama_lengkap' => 'Nasabah A',
            'email' => 'a.lap@audit.test',
            'password' => 'password123',
            'role' => 'nasabah',
        ], $admin);
        $userB = app(UserManagementService::class)->create([
            'nama_lengkap' => 'Nasabah B',
            'email' => 'b.lap@audit.test',
            'password' => 'password123',
            'role' => 'nasabah',
        ], $admin);

        $setoranA = app(SetoranService::class)->record([
            'nasabah_id' => $userA->nasabah->id,
            'sandi_id' => $sandi->id,
            'berat_kg' => '600.000',
        ], $petugas);
        app(SetoranService::class)->record([
            'nasabah_id' => $userB->nasabah->id,
            'sandi_id' => $sandi->id,
            'berat_kg' => '400.000',
        ], $petugas);

        // Setoran tambahan yang belum final (tidak boleh masuk Mutasi Saldo Fix)
        app(SetoranService::class)->record([
            'nasabah_id' => $userA->nasabah->id,
            'sandi_id' => $sandi->id,
            'berat_kg' => '50.000',
        ], $petugas);

        $periodeId = $setoranA->fresh()->periode_id;
        $periodeService = app(PeriodeService::class);
        $periodeService->updateTarifMargin($periodeId, $sandi->id, '100', $ketua);
        $periodeService->finalize($periodeId, $ketua);

        // Pencairan selesai untuk Nasabah A
        $pencairanService = app(PencairanService::class);
        $p = $pencairanService->ajukan($userA, '200000');
        $approved = $pencairanService->approve($p->id, $bendahara);
        $pencairanService->confirmSerahTerima($approved->id, $approved->kode_verifikasi, $bendahara);

        // Cek LaporanService::saldoTabungan() per nasabah (I-5, LAP-02)
        $rows = app(LaporanService::class)->saldoTabungan();
        $rowsA = array_values(array_filter($rows, fn ($r) => $r['nasabah_id'] === $userA->nasabah->id));
        $rowsB = array_values(array_filter($rows, fn ($r) => $r['nasabah_id'] === $userB->nasabah->id));

        $saldoFixA = (float) BukuTabungan::where('nasabah_id', $userA->nasabah->id)->value('saldo_fix_total');
        $saldoFixB = (float) BukuTabungan::where('nasabah_id', $userB->nasabah->id)->value('saldo_fix_total');

        $this->assertCount(2, $rowsA); // 1 kredit final + 1 debet pencairan selesai
        $this->assertEqualsWithDelta($saldoFixA, (float) end($rowsA)['saldo_berjalan'], 0.005);
        $this->assertEqualsWithDelta($saldoFixB, (float) end($rowsB)['saldo_berjalan'], 0.005);

        // Cek BukuTabunganService::riwayat() juga konsisten
        $riwayatA = app(BukuTabunganService::class)->riwayat($userA)['paginator']->items();
        $this->assertEqualsWithDelta($saldoFixA, (float) $riwayatA[0]['saldo_berjalan'], 0.005);
    }
}
