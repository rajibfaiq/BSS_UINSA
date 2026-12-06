<?php

namespace Tests\Feature\Audit;

use App\Exceptions\DomainException;
use App\Models\SandiSampah;
use App\Models\User;
use App\Services\PeriodeService;
use App\Services\SandiService;
use App\Services\SetoranService;
use App\Services\UserManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PeriodeAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'nama_lengkap' => 'User ' . $role,
            'email' => $email,
            'password_hash' => Hash::make('password123'),
            'role' => $role,
            'status_akun' => 'Aktif',
        ]);
    }

    private function prepareTerbentukPeriode(User $admin, User $petugas): array
    {
        $sandi = app(SandiService::class)->create([
            'kode' => 'A1',
            'jenis' => 'Kardus',
            'kategori' => 'Kertas',
            'harga_acuan' => '1000',
            'is_active' => true,
        ], $admin);

        $nasabahUser = app(UserManagementService::class)->create([
            'nama_lengkap' => 'Nasabah Uji',
            'email' => 'nasabah.auth@audit.test',
            'password' => 'password123',
            'role' => 'nasabah',
        ], $admin);

        $setoran = app(SetoranService::class)->record([
            'nasabah_id' => $nasabahUser->nasabah->id,
            'sandi_id' => $sandi->id,
            'berat_kg' => '1000.000',
        ], $petugas);

        return [$setoran->periode, $sandi];
    }

    public function test_bendahara_ditolak_isi_tarif_dan_finalisasi_di_web_dan_service(): void
    {
        $admin = $this->makeUser('admin', 'admin.auth@audit.test');
        $petugas = $this->makeUser('petugas_piket', 'petugas.auth@audit.test');
        $bendahara = $this->makeUser('bendahara', 'bendahara.auth@audit.test');
        [$periode, $sandi] = $this->prepareTerbentukPeriode($admin, $petugas);

        $tarifId = $periode->tarifSandis()->first()->id;

        $this->actingAs($bendahara)
            ->post("/periode/{$periode->id}/tarif", [
                'tarifs' => [['tarif_id' => $tarifId, 'nilai' => '100']],
            ])
            ->assertForbidden();

        $this->actingAs($bendahara)
            ->post("/periode/{$periode->id}/finalisasi")
            ->assertForbidden();

        // Bendahara tetap boleh melihat halaman pantau periode (PER-06)
        $this->actingAs($bendahara)
            ->get('/portal/bendahara/periode')
            ->assertOk();

        $this->expectException(DomainException::class);
        app(PeriodeService::class)->updateTarifMargin($periode->id, $sandi->id, '100', $bendahara);
    }

    public function test_ketua_berwenang_isi_tarif_dan_finalisasi(): void
    {
        $admin = $this->makeUser('admin', 'admin2.auth@audit.test');
        $petugas = $this->makeUser('petugas_piket', 'petugas2.auth@audit.test');
        $ketua = $this->makeUser('ketua', 'ketua.auth@audit.test');
        [$periode] = $this->prepareTerbentukPeriode($admin, $petugas);

        $tarifId = $periode->tarifSandis()->first()->id;

        $this->actingAs($ketua)
            ->post("/periode/{$periode->id}/tarif", [
                'tarifs' => [['tarif_id' => $tarifId, 'nilai' => '100']],
            ])
            ->assertRedirect();

        $this->actingAs($ketua)
            ->post("/periode/{$periode->id}/finalisasi")
            ->assertRedirect();

        $this->assertSame('Final', $periode->fresh()->status);
    }
}
