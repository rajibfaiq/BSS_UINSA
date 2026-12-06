<?php

namespace Tests\Feature\Audit;

use App\Exceptions\DomainException;
use App\Models\BukuTabungan;
use App\Models\PengajuanPencairan;
use App\Models\User;
use App\Services\PencairanService;
use App\Services\PeriodeService;
use App\Services\SandiService;
use App\Services\SetoranService;
use App\Services\UserManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PencairanExpiryTest extends TestCase
{
    use RefreshDatabase;

    private function setupNasabahWithSaldo(): array
    {
        $admin = User::create([
            'nama_lengkap' => 'Admin Expiry',
            'email' => 'admin.exp@audit.test',
            'password_hash' => Hash::make('password123'),
            'role' => 'admin',
            'status_akun' => 'Aktif',
        ]);
        $petugas = User::create([
            'nama_lengkap' => 'Petugas Expiry',
            'email' => 'petugas.exp@audit.test',
            'password_hash' => Hash::make('password123'),
            'role' => 'petugas_piket',
            'status_akun' => 'Aktif',
        ]);
        $ketua = User::create([
            'nama_lengkap' => 'Ketua Expiry',
            'email' => 'ketua.exp@audit.test',
            'password_hash' => Hash::make('password123'),
            'role' => 'ketua',
            'status_akun' => 'Aktif',
        ]);
        $bendahara = User::create([
            'nama_lengkap' => 'Bendahara Expiry',
            'email' => 'bendahara.exp@audit.test',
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

        $nasabahUser = app(UserManagementService::class)->create([
            'nama_lengkap' => 'Nasabah Expiry',
            'email' => 'nasabah.exp@audit.test',
            'password' => 'password123',
            'role' => 'nasabah',
        ], $admin);

        $setoran = app(SetoranService::class)->record([
            'nasabah_id' => $nasabahUser->nasabah->id,
            'sandi_id' => $sandi->id,
            'berat_kg' => '1000.000',
        ], $petugas);

        $periodeService = app(PeriodeService::class);
        $periodeService->updateTarifMargin($setoran->periode_id, $sandi->id, '100', $ketua);
        $periodeService->finalize($setoran->periode_id, $ketua);

        return [$nasabahUser, $bendahara];
    }

    public function test_kode_kedaluwarsa_ditolak_lookup_dan_serah_terima(): void
    {
        [$nasabahUser, $bendahara] = $this->setupNasabahWithSaldo();
        $service = app(PencairanService::class);

        $pengajuan = $service->ajukan($nasabahUser, '200000');
        $approved = $service->approve($pengajuan->id, $bendahara);

        // Simulasikan sudah lewat 7 hari
        $approved->update(['disetujui_at' => now()->subDays(7)->subMinute()]);

        try {
            $service->lookupByKode($approved->kode_verifikasi);
            $this->fail('Lookup kode kedaluwarsa seharusnya ditolak.');
        } catch (DomainException $e) {
            $this->assertSame('INVALID_VERIFICATION_CODE', $e->errorCode());
        }

        $this->expectException(DomainException::class);
        $service->confirmSerahTerima($approved->id, $approved->kode_verifikasi, $bendahara);
    }

    public function test_scheduler_command_menandai_kedaluwarsa_dan_melepas_saldo_tertahan(): void
    {
        [$nasabahUser, $bendahara] = $this->setupNasabahWithSaldo();
        $service = app(PencairanService::class);

        $pengajuan = $service->ajukan($nasabahUser, '200000');
        $approved = $service->approve($pengajuan->id, $bendahara);
        $approved->update(['disetujui_at' => now()->subDays(8)]);

        $this->artisan('bss:expire-pencairan')->assertExitCode(0);

        $fresh = PengajuanPencairan::findOrFail($approved->id);
        $this->assertSame('Kedaluwarsa', $fresh->status);
        $this->assertNull($fresh->kode_verifikasi);

        $buku = BukuTabungan::where('nasabah_id', $nasabahUser->nasabah->id)->firstOrFail();
        $this->assertEqualsWithDelta(0.0, (float) $buku->saldo_tertahan_pencairan, 0.005);
        $this->assertEqualsWithDelta(900000.0, (float) $buku->saldo_tersedia, 0.005);
    }
}
