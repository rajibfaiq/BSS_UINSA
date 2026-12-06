<?php

namespace Tests\Feature\Audit;

use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\PengajuanPencairan;
use App\Models\PeriodePengepulan;
use App\Models\SetoranSampah;
use App\Models\User;
use App\Services\KasService;
use App\Services\PencairanService;
use App\Services\PeriodeService;
use App\Services\SandiService;
use App\Services\SetoranService;
use App\Services\UserManagementService;
use App\Support\Money;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Throwable;

/**
 * Uji invarian PRD BSS v1.0, alur finalisasi, pencairan, dan K-1 s.d. K-3.
 * Acuan: PRD bagian 5 (perhitungan), 8.3 (PER-xx), 8.4 (CAI-xx), 12 (I-1 s.d. I-7).
 *
 * Aturan: bagian ADAPTER dihubungkan ke kode aplikasi (service/model yang
 * dipakai alur asli, bukan insert langsung ke tabel). Bagian UJI tidak boleh
 * diubah kecuali PRD berubah. Uji yang gagal = penyimpangan dari PRD.
 *
 * Skenario (total 1.000 kg agar periode terbentuk):
 *   Sandi A1, harga snapshot awal Rp1.000.
 *   Nasabah A setor 600,000 kg @ Rp1.000.
 *   Harga acuan A1 naik jadi Rp1.200.
 *   Nasabah B setor 400,000 kg @ Rp1.200  -> periode Terbentuk.
 *   Tarif margin A1 = Rp100 per kg.
 *   Harapan: Nilai Final A = 600 x 900 = 540.000; B = 400 x 1.100 = 440.000;
 *            margin = 100.000; jumlah snapshot = 1.080.000 (= 540.000 + 440.000 + 100.000).
 */
class FinalisasiPeriodeTest extends TestCase
{
    use RefreshDatabase;

    private $nasabahA;
    private $nasabahB;
    private $sandiA1;
    private $periode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sandiA1 = $this->buatSandi('A1', '1000');
        $this->nasabahA = $this->buatNasabah('Nasabah A');
        $this->nasabahB = $this->buatNasabah('Nasabah B');

        $this->catatSetoran($this->nasabahA, $this->sandiA1, '600.000');
        $this->ubahHargaAcuan($this->sandiA1, '1200');
        $this->catatSetoran($this->nasabahB, $this->sandiA1, '400.000');

        $this->periode = $this->periodeTerbentuk();
    }

    // ------------------------------------------------------------------
    // UJI
    // ------------------------------------------------------------------

    /** K-1, PER-05: Harga Fix dihitung dari harga snapshot tiap setoran. */
    public function test_nilai_final_memakai_harga_snapshot_setoran(): void
    {
        $this->isiTarifMargin($this->periode, $this->sandiA1, '100');
        $this->finalisasi($this->periode);

        $this->assertUang(540000, $this->saldoFix($this->nasabahA));
        $this->assertUang(440000, $this->saldoFix($this->nasabahB));
    }

    /** I-2, BR-18: nilai final + margin = jumlah (berat x harga snapshot). */
    public function test_nilai_final_ditambah_margin_sama_dengan_jumlah_snapshot(): void
    {
        $this->isiTarifMargin($this->periode, $this->sandiA1, '100');
        $kasSebelum = $this->saldoKas();
        $this->finalisasi($this->periode);

        $margin = $this->saldoKas() - $kasSebelum;
        $nilaiFinal = $this->saldoFix($this->nasabahA) + $this->saldoFix($this->nasabahB);

        $this->assertUang(100000, $margin);
        $this->assertUang(1080000, $nilaiFinal + $margin);
        $this->assertUang($this->jumlahSnapshot($this->periode), $nilaiFinal + $margin);
    }

    /** I-1: total Dana Tabungan Nasabah = jumlah Saldo Fix semua nasabah. */
    public function test_dana_tabungan_nasabah_sama_dengan_jumlah_saldo_fix(): void
    {
        $this->isiTarifMargin($this->periode, $this->sandiA1, '100');
        $this->finalisasi($this->periode);

        $this->assertUang(
            $this->saldoFix($this->nasabahA) + $this->saldoFix($this->nasabahB),
            $this->totalDanaTabungan()
        );
    }

    /** PER-04, BR-07: tarif NULL membuat finalisasi ditolak tanpa mengubah saldo. */
    public function test_finalisasi_ditolak_bila_tarif_masih_null(): void
    {
        $kasSebelum = $this->saldoKas();

        $this->assertDitolak(fn () => $this->finalisasi($this->periode));

        $this->assertUang(0, $this->saldoFix($this->nasabahA));
        $this->assertUang(0, $this->totalDanaTabungan());
        $this->assertUang($kasSebelum, $this->saldoKas());
    }

    /** PER-03, K-1: tarif tidak boleh melebihi harga snapshot terendah sandi itu. */
    public function test_tarif_melebihi_harga_snapshot_terendah_ditolak(): void
    {
        // harga snapshot terendah A1 pada periode ini = 1.000
        $this->assertDitolak(fn () => $this->isiTarifMargin($this->periode, $this->sandiA1, '1001'));
        $this->assertDitolak(fn () => $this->isiTarifMargin($this->periode, $this->sandiA1, '-1'));
    }

    /** I-7, NFR-13: kegagalan di tengah finalisasi membatalkan seluruh perubahan. */
    public function test_finalisasi_atomik_saat_gagal_di_tengah_proses(): void
    {
        $this->isiTarifMargin($this->periode, $this->sandiA1, '100');
        $kasSebelum = $this->saldoKas();

        $this->assertDitolak(fn () => $this->finalisasiDenganKegagalanDiTengah($this->periode));

        $this->assertUang(0, $this->saldoFix($this->nasabahA));
        $this->assertUang(0, $this->saldoFix($this->nasabahB));
        $this->assertUang(0, $this->totalDanaTabungan());
        $this->assertUang($kasSebelum, $this->saldoKas());
        $this->assertNotSame('Final', $this->statusPeriode($this->periode));
    }

    /** CAI-04, I-4: pencairan Selesai mengurangi saldo dan Dana Tabungan, bukan Kas BSS. */
    public function test_pencairan_selesai_tidak_mengubah_kas_bss(): void
    {
        $this->siapkanPeriodeFinal();
        $kasSebelum = $this->saldoKas();
        $danaSebelum = $this->totalDanaTabungan();

        $this->pencairanSelesai($this->nasabahA, '300000');

        $this->assertUang(240000, $this->saldoFix($this->nasabahA));
        $this->assertUang($danaSebelum - 300000, $this->totalDanaTabungan());
        $this->assertUang($kasSebelum, $this->saldoKas());
    }

    /** CAI-01, BR-08, I-3: nominal melebihi Saldo Tersedia ditolak. */
    public function test_pengajuan_melebihi_saldo_tersedia_ditolak(): void
    {
        $this->siapkanPeriodeFinal();

        $this->assertDitolak(fn () => $this->ajukanPencairan($this->nasabahA, '540001'));
        $this->assertUang(540000, $this->saldoTersedia($this->nasabahA));
    }

    /** K-3: satu pengajuan aktif per nasabah; saldo tertahan mengurangi Saldo Tersedia. */
    public function test_hanya_satu_pengajuan_aktif_per_nasabah(): void
    {
        $this->siapkanPeriodeFinal();

        $this->ajukanPencairan($this->nasabahA, '300000');
        $this->assertUang(240000, $this->saldoTersedia($this->nasabahA));
        $this->assertUang(540000, $this->saldoFix($this->nasabahA));

        // masih dalam batas saldo tersedia, tetapi pengajuan kedua tidak boleh
        $this->assertDitolak(fn () => $this->ajukanPencairan($this->nasabahA, '100000'));
    }

    /** CAI-02: pengajuan ditolak melepas saldo tertahan dan tidak punya kode. */
    public function test_penolakan_pencairan_melepas_saldo_tertahan(): void
    {
        $this->siapkanPeriodeFinal();

        $pengajuan = $this->ajukanPencairan($this->nasabahA, '300000');
        $this->tolakPencairan($pengajuan, 'Bukti tidak sesuai');

        $this->assertUang(540000, $this->saldoTersedia($this->nasabahA));
        $this->assertNull($this->kodeVerifikasi($pengajuan));
    }

    // ------------------------------------------------------------------
    // PEMBANTU UJI
    // ------------------------------------------------------------------

    private function siapkanPeriodeFinal(): void
    {
        $this->isiTarifMargin($this->periode, $this->sandiA1, '100');
        $this->finalisasi($this->periode);
    }

    private function pencairanSelesai($nasabah, string $nominal): void
    {
        $pengajuan = $this->ajukanPencairan($nasabah, $nominal);
        $kode = $this->setujuiPencairan($pengajuan);
        $this->serahTerima($kode);
    }

    private function assertUang($diharapkan, $aktual): void
    {
        $this->assertEqualsWithDelta((float) $diharapkan, (float) $aktual, 0.005);
    }

    /** Ditolak = melempar ValidationException, HttpException, atau DomainException. */
    private function assertDitolak(callable $aksi): void
    {
        try {
            $aksi();
        } catch (Throwable $e) {
            $this->assertTrue(
                $e instanceof \Illuminate\Validation\ValidationException
                || $e instanceof \Symfony\Component\HttpKernel\Exception\HttpException
                || $e instanceof \DomainException
                || $e instanceof \Illuminate\Auth\Access\AuthorizationException,
                'Aksi ditolak dengan exception tak terduga: ' . get_class($e) . ' - ' . $e->getMessage()
            );
            return;
        }
        $this->fail('Aksi seharusnya ditolak, tetapi berhasil.');
    }

    // ------------------------------------------------------------------
    // ADAPTER: hubungkan ke kode aplikasi. Pakai service/endpoint yang
    // sama dengan alur asli (termasuk validasi dan transaksi DB).
    // Jangan insert langsung ke tabel saldo atau kas.
    // ------------------------------------------------------------------

    private ?User $adminActor = null;
    private ?User $petugasActor = null;
    private ?User $ketuaActor = null;
    private ?User $bendaharaActor = null;
    private int $nasabahCounter = 0;

    private function actor(string $role): User
    {
        $prop = match ($role) {
            'admin' => 'adminActor',
            'petugas_piket' => 'petugasActor',
            'ketua' => 'ketuaActor',
            'bendahara' => 'bendaharaActor',
        };

        if ($this->{$prop} !== null) {
            return $this->{$prop};
        }

        return $this->{$prop} = User::create([
            'nama_lengkap' => 'Aktor ' . $role,
            'email' => $role . '@audit.test',
            'password_hash' => Hash::make('password123'),
            'role' => $role,
            'status_akun' => 'Aktif',
        ]);
    }

    private function buatNasabah(string $nama)
    {
        $this->nasabahCounter++;

        return app(UserManagementService::class)->create([
            'nama_lengkap' => $nama,
            'email' => "nasabah{$this->nasabahCounter}@audit.test",
            'password' => 'password123',
            'role' => 'nasabah',
            'status_akun' => 'Aktif',
        ], $this->actor('admin'));
    }

    private function buatSandi(string $kode, string $hargaAcuan)
    {
        return app(SandiService::class)->create([
            'kode' => $kode,
            'jenis' => "Jenis {$kode}",
            'kategori' => 'Kertas',
            'harga_acuan' => $hargaAcuan,
            'is_active' => true,
        ], $this->actor('admin'));
    }

    private function ubahHargaAcuan($sandi, string $hargaBaru): void
    {
        app(SandiService::class)->update($sandi, [
            'harga_acuan' => $hargaBaru,
        ], $this->actor('admin'));
    }

    private function catatSetoran($nasabah, $sandi, string $beratKg)
    {
        return app(SetoranService::class)->record([
            'nasabah_id' => $nasabah->nasabah->id,
            'sandi_id' => $sandi->id,
            'berat_kg' => $beratKg,
        ], $this->actor('petugas_piket'));
    }

    private function periodeTerbentuk()
    {
        return PeriodePengepulan::where('status', 'Terbentuk')
            ->orderByDesc('id')
            ->firstOrFail();
    }

    private function isiTarifMargin($periode, $sandi, string $tarifPerKg): void
    {
        app(PeriodeService::class)->updateTarifMargin(
            $periode->id,
            $sandi->id,
            $tarifPerKg,
            $this->actor('ketua')
        );
    }

    private function finalisasi($periode): void
    {
        app(PeriodeService::class)->finalize($periode->id, $this->actor('ketua'));
    }

    private function finalisasiDenganKegagalanDiTengah($periode): void
    {
        app(PeriodeService::class)->finalize(
            $periode->id,
            $this->actor('ketua'),
            function (): void {
                throw new DomainException('Simulasi kegagalan di tengah finalisasi.');
            }
        );
    }

    private function statusPeriode($periode): string
    {
        return (string) PeriodePengepulan::whereKey($periode->id)->value('status');
    }

    private function jumlahSnapshot($periode): float
    {
        $setorans = SetoranSampah::where('periode_id', $periode->id)
            ->where('status', '!=', 'Void')
            ->get(['berat_kg', 'harga_acuan_snapshot']);

        $total = '0.00';
        foreach ($setorans as $s) {
            $baris = Money::mul((string) $s->berat_kg, (string) $s->harga_acuan_snapshot, 2);
            $total = Money::add($total, $baris, 2);
        }

        return (float) $total;
    }

    private function saldoFix($nasabah): float
    {
        return (float) BukuTabungan::where('nasabah_id', $nasabah->nasabah->id)->value('saldo_fix_total');
    }

    private function saldoTersedia($nasabah): float
    {
        return (float) BukuTabungan::where('nasabah_id', $nasabah->nasabah->id)->value('saldo_tersedia');
    }

    private function totalDanaTabungan(): float
    {
        return (float) (DanaTabunganNasabah::value('total_dana') ?? '0.00');
    }

    private function saldoKas(): float
    {
        return (float) app(KasService::class)->currentSaldo();
    }

    private function ajukanPencairan($nasabah, string $nominal)
    {
        return app(PencairanService::class)->ajukan($nasabah, $nominal);
    }

    private function setujuiPencairan($pengajuan)
    {
        return app(PencairanService::class)
            ->approve($pengajuan->id, $this->actor('bendahara'))
            ->kode_verifikasi;
    }

    private function tolakPencairan($pengajuan, string $alasan): void
    {
        app(PencairanService::class)->reject($pengajuan->id, $alasan, $this->actor('bendahara'));
    }

    private function kodeVerifikasi($pengajuan)
    {
        return PengajuanPencairan::whereKey($pengajuan->id)->value('kode_verifikasi');
    }

    private function serahTerima($kode): void
    {
        $service = app(PencairanService::class);
        $pengajuan = $service->lookupByKode((string) $kode);
        $service->confirmSerahTerima($pengajuan->id, (string) $kode, $this->actor('bendahara'));
    }
}