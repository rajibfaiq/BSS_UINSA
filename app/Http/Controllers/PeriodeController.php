<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Models\PeriodePengepulan;
use App\Models\PeriodeTarifSandi;
use App\Services\PeriodeService;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PeriodeController extends Controller
{
    public function __construct(
        private readonly PeriodeService $periodeService,
    ) {}

    public function index(Request $request)
    {
        $role = $request->user()->role;

        return redirect($role === 'ketua' ? '/portal/ketua/pengesahan' : '/portal/bendahara/periode');
    }

    public function inputNota(Request $request, int $id)
    {
        $data = $request->validate([
            'total_nilai_kotor' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $periode = PeriodePengepulan::findOrFail($id);
            if ($periode->status === 'Final') {
                return back()->with('error', 'Periode sudah Final, tidak dapat diubah.');
            }

            $before = $periode->only(['total_nilai_kotor', 'status']);
            $periode->update([
                'total_nilai_kotor' => $data['total_nilai_kotor'],
            ]);

            AuditLogger::log(
                $request->user()->id,
                'Input Nota Periode',
                'periode_pengepulan',
                $periode->id,
                $before,
                $periode->fresh()->only(['total_nilai_kotor', 'status'])
            );

            return back()->with('success', 'Data nota penjualan periode berhasil disimpan dan diajukan ke Ketua BSS.');
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Periode pengepulan tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menyimpan nota periode', ['id' => $id, 'exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan nota periode.');
        }
    }

    public function updateTarif(Request $request, int $id)
    {
        $data = $request->validate([
            'tarifs' => ['required', 'array'],
            'tarifs.*.tarif_id' => ['required', 'exists:periode_tarif_sandi,id'],
            'tarifs.*.nilai' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            foreach ($data['tarifs'] as $item) {
                $tarif = PeriodeTarifSandi::findOrFail($item['tarif_id']);
                $this->periodeService->updateTarifMargin(
                    $id,
                    (int) $tarif->sandi_id,
                    (string) $item['nilai'],
                    $request->user()
                );
            }

            return back()->with('success', 'Tarif margin berhasil disimpan.');
        } catch (DomainException $e) {
            return back()->withErrors(['tarifs' => $e->getMessage()]);
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Periode atau tarif sandi tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui tarif periode', ['id' => $id, 'exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan tarif margin.');
        }
    }

    public function finalisasi(Request $request, int $id)
    {
        try {
            $periode = $this->periodeService->finalize($id, $request->user());

            return back()->with('success', "Periode {$periode->kode_periode} berhasil difinalisasi. Saldo Fix nasabah, Dana Tabungan, dan Kas BSS telah diperbarui.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Periode pengepulan tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal memfinalisasi periode', ['id' => $id, 'exception' => $e]);

            return back()->with('error', 'Terjadi kesalahan saat memfinalisasi periode.');
        }
    }
}
