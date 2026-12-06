<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\MutasiDanaTabungan;
use App\Models\Nasabah;
use App\Models\PengajuanPencairan;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\CodeGenerator;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class PencairanService
{
    public function ajukan(User $nasabahUser, string $nominal, string $metode = 'Tunai', ?string $tujuan = null): PengajuanPencairan
    {
        $nominalStr = Money::roundRupiah($nominal);
        if (Money::compare($nominalStr, '0') <= 0) {
            throw new DomainException('Nominal pencairan harus lebih dari 0.', 'INVALID_NOMINAL', 422);
        }

        return DB::transaction(function () use ($nasabahUser, $nominalStr, $metode, $tujuan) {
            $nasabah = Nasabah::where('user_id', $nasabahUser->id)->firstOrFail();
            $buku = BukuTabungan::where('nasabah_id', $nasabah->id)->lockForUpdate()->firstOrFail();

            $hasActive = PengajuanPencairan::where('nasabah_id', $nasabah->id)
                ->whereIn('status', ['Diajukan', 'Disetujui'])
                ->lockForUpdate()
                ->exists();

            if ($hasActive) {
                throw new DomainException(
                    'Anda masih memiliki pengajuan pencairan aktif (Diajukan atau Disetujui).',
                    'ACTIVE_PENCAIRAN_EXISTS',
                    422
                );
            }

            if (Money::compare($nominalStr, (string) $buku->saldo_tersedia) > 0) {
                throw new DomainException(
                    'Nominal pengajuan melebihi saldo tersedia.',
                    'INSUFFICIENT_BALANCE',
                    422
                );
            }

            $newTertahan = Money::add((string) $buku->saldo_tertahan_pencairan, $nominalStr, 2);
            $newTersedia = Money::sub((string) $buku->saldo_fix_total, $newTertahan, 2);

            $buku->update([
                'saldo_tertahan_pencairan' => $newTertahan,
                'saldo_tersedia' => $newTersedia,
                'updated_at' => now(),
            ]);

            $lastId = (int) PengajuanPencairan::lockForUpdate()->max('id');
            $noPengajuan = sprintf('PC-%s-%04d', now()->format('Y'), $lastId + 1);

            $pengajuan = PengajuanPencairan::create([
                'no_pengajuan' => $noPengajuan,
                'nasabah_id' => $nasabah->id,
                'nominal' => $nominalStr,
                'metode_pencairan' => $metode,
                'tujuan_transfer' => $tujuan,
                'status' => 'Diajukan',
                'created_at' => now(),
            ]);

            AuditLogger::log(
                $nasabahUser->id,
                'Ajukan Pencairan',
                'pengajuan_pencairan',
                $pengajuan->id,
                null,
                $pengajuan->only(['no_pengajuan', 'nominal', 'status'])
            );

            return $pengajuan;
        });
    }

    public function approve(int $id, User $bendahara): PengajuanPencairan
    {
        return DB::transaction(function () use ($id, $bendahara) {
            $pengajuan = PengajuanPencairan::lockForUpdate()->findOrFail($id);

            if ($pengajuan->status !== 'Diajukan') {
                throw new DomainException(
                    'Pengajuan pencairan ini sudah diproses sebelumnya.',
                    'INVALID_PENCAIRAN_STATUS',
                    422
                );
            }

            do {
                $kode = CodeGenerator::verificationCode();
            } while (PengajuanPencairan::where('kode_verifikasi', $kode)->exists());

            $sebelum = $pengajuan->only(['status']);

            $pengajuan->update([
                'status' => 'Disetujui',
                'kode_verifikasi' => $kode,
                'diproses_oleh' => $bendahara->id,
                'disetujui_at' => now(),
            ]);

            AuditLogger::log(
                $bendahara->id,
                'Setujui Pencairan',
                'pengajuan_pencairan',
                $pengajuan->id,
                $sebelum,
                ['status' => 'Disetujui', 'diproses_oleh' => $bendahara->id]
            );

            return $pengajuan->fresh(['nasabah.user']);
        });
    }

    public function reject(int $id, string $alasan, User $bendahara): PengajuanPencairan
    {
        return DB::transaction(function () use ($id, $alasan, $bendahara) {
            $pengajuan = PengajuanPencairan::lockForUpdate()->findOrFail($id);

            if ($pengajuan->status !== 'Diajukan') {
                throw new DomainException(
                    'Pengajuan pencairan ini sudah diproses sebelumnya.',
                    'INVALID_PENCAIRAN_STATUS',
                    422
                );
            }

            $buku = BukuTabungan::where('nasabah_id', $pengajuan->nasabah_id)->lockForUpdate()->firstOrFail();

            $newTertahan = Money::sub((string) $buku->saldo_tertahan_pencairan, (string) $pengajuan->nominal, 2);
            if (Money::compare($newTertahan, '0') < 0) {
                $newTertahan = '0.00';
            }
            $newTersedia = Money::sub((string) $buku->saldo_fix_total, $newTertahan, 2);

            $buku->update([
                'saldo_tertahan_pencairan' => $newTertahan,
                'saldo_tersedia' => $newTersedia,
                'updated_at' => now(),
            ]);

            $sebelum = $pengajuan->only(['status']);

            $pengajuan->update([
                'status' => 'Ditolak',
                'alasan_penolakan' => $alasan,
                'kode_verifikasi' => null,
                'diproses_oleh' => $bendahara->id,
            ]);

            AuditLogger::log(
                $bendahara->id,
                'Tolak Pencairan',
                'pengajuan_pencairan',
                $pengajuan->id,
                $sebelum,
                ['status' => 'Ditolak', 'alasan_penolakan' => $alasan],
                $alasan
            );

            return $pengajuan->fresh(['nasabah.user']);
        });
    }

    /**
     * Cek apakah kode verifikasi pencairan sudah melewati masa berlaku (K-4: 7 hari).
     */
    public function isKodeExpired(PengajuanPencairan $pengajuan): bool
    {
        if ($pengajuan->status !== 'Disetujui' || $pengajuan->disetujui_at === null) {
            return false;
        }

        $ttlDays = (int) config('bss.pencairan_code_ttl_days', 7);

        return now()->greaterThan($pengajuan->disetujui_at->copy()->addDays($ttlDays));
    }

    /**
     * Lookup kode serah terima (BR-09, CAI-03): kode salah, tidak Disetujui, atau kedaluwarsa TIDAK boleh membocorkan data nasabah.
     */
    public function lookupByKode(string $kode): PengajuanPencairan
    {
        $pengajuan = PengajuanPencairan::with(['nasabah.user'])
            ->where('kode_verifikasi', strtoupper(trim($kode)))
            ->where('status', 'Disetujui')
            ->first();

        if (! $pengajuan || $this->isKodeExpired($pengajuan)) {
            throw new DomainException(
                'Kode verifikasi tidak valid, sudah kedaluwarsa, atau tidak tersedia untuk serah terima.',
                'INVALID_VERIFICATION_CODE',
                404
            );
        }

        return $pengajuan;
    }

    public function confirmSerahTerima(int $id, string $kode, User $bendahara): PengajuanPencairan
    {
        return DB::transaction(function () use ($id, $kode, $bendahara) {
            $pengajuan = PengajuanPencairan::lockForUpdate()->findOrFail($id);

            if ($pengajuan->status !== 'Disetujui' || ! hash_equals((string) $pengajuan->kode_verifikasi, strtoupper(trim($kode)))) {
                throw new DomainException(
                    'Kode verifikasi tidak valid atau pencairan belum berstatus Disetujui.',
                    'INVALID_VERIFICATION_CODE',
                    422
                );
            }

            if ($this->isKodeExpired($pengajuan)) {
                throw new DomainException(
                    'Kode verifikasi sudah kedaluwarsa (melebihi batas 7 hari).',
                    'VERIFICATION_CODE_EXPIRED',
                    422
                );
            }

            $buku = BukuTabungan::where('nasabah_id', $pengajuan->nasabah_id)->lockForUpdate()->firstOrFail();
            $nominal = (string) $pengajuan->nominal;

            $newFixTotal = Money::sub((string) $buku->saldo_fix_total, $nominal, 2);
            $newTertahan = Money::sub((string) $buku->saldo_tertahan_pencairan, $nominal, 2);
            if (Money::compare($newTertahan, '0') < 0) {
                $newTertahan = '0.00';
            }
            $newTersedia = Money::sub($newFixTotal, $newTertahan, 2);

            $buku->update([
                'saldo_fix_total' => $newFixTotal,
                'saldo_tertahan_pencairan' => $newTertahan,
                'saldo_tersedia' => $newTersedia,
                'updated_at' => now(),
            ]);

            $danaSingleton = DanaTabunganNasabah::lockForUpdate()->first();
            if (! $danaSingleton) {
                $danaSingleton = DanaTabunganNasabah::create([
                    'total_dana' => '0.00',
                    'updated_at' => now(),
                ]);
            }

            $danaSingleton->update([
                'total_dana' => Money::sub((string) $danaSingleton->total_dana, $nominal, 2),
                'updated_at' => now(),
            ]);

            MutasiDanaTabungan::create([
                'nasabah_id' => $pengajuan->nasabah_id,
                'jenis' => 'Kurang',
                'nominal' => $nominal,
                'saldo_dana_setelah' => $newFixTotal,
                'referensi_tipe' => 'pencairan',
                'referensi_id' => $pengajuan->id,
                'created_at' => now(),
            ]);

            $sebelum = $pengajuan->only(['status']);
            $pengajuan->update([
                'status' => 'Selesai',
                'diproses_oleh' => $bendahara->id,
                'selesai_at' => now(),
            ]);

            AuditLogger::log(
                $bendahara->id,
                'Konfirmasi Serah Terima Pencairan',
                'pengajuan_pencairan',
                $pengajuan->id,
                $sebelum,
                ['status' => 'Selesai', 'nominal' => $nominal]
            );

            return $pengajuan->fresh(['nasabah.user']);
        });
    }

    /**
     * Ubah pengajuan Disetujui yang melewati batas masa berlaku kode menjadi Kedaluwarsa dan lepas Saldo Tertahan (CAI-05, K-4).
     */
    public function expireOverdue(?int $actorUserId = null): int
    {
        $ttlDays = (int) config('bss.pencairan_code_ttl_days', 7);
        $cutoff = now()->subDays($ttlDays);

        return DB::transaction(function () use ($cutoff, $actorUserId) {
            $overdueList = PengajuanPencairan::where('status', 'Disetujui')
                ->whereNotNull('disetujui_at')
                ->where('disetujui_at', '<', $cutoff)
                ->lockForUpdate()
                ->get();

            $count = 0;
            foreach ($overdueList as $pengajuan) {
                $buku = BukuTabungan::where('nasabah_id', $pengajuan->nasabah_id)->lockForUpdate()->firstOrFail();

                $newTertahan = Money::sub((string) $buku->saldo_tertahan_pencairan, (string) $pengajuan->nominal, 2);
                $newTersedia = Money::sub((string) $buku->saldo_fix_total, $newTertahan, 2);

                $buku->update([
                    'saldo_tertahan_pencairan' => $newTertahan,
                    'saldo_tersedia' => $newTersedia,
                    'updated_at' => now(),
                ]);

                $sebelum = $pengajuan->only(['status', 'kode_verifikasi']);
                $pengajuan->update([
                    'status' => 'Kedaluwarsa',
                    'kode_verifikasi' => null,
                ]);

                AuditLogger::log(
                    $actorUserId,
                    'Pencairan Kedaluwarsa Otomatis',
                    'pengajuan_pencairan',
                    $pengajuan->id,
                    $sebelum,
                    ['status' => 'Kedaluwarsa', 'kode_verifikasi' => null]
                );

                $count++;
            }

            return $count;
        });
    }

    public function listAll(?string $status = null, ?string $q = null, int $perPage = 25)
    {
        $query = PengajuanPencairan::with(['nasabah.user'])
            ->orderByDesc('id');

        if ($status !== null && trim($status) !== '') {
            $query->where('status', trim($status));
        }

        if ($q !== null && trim($q) !== '') {
            $like = '%'.trim($q).'%';
            $query->where(function ($sub) use ($like) {
                $sub->where('no_pengajuan', 'like', $like)
                    ->orWhereHas('nasabah', function ($nq) use ($like) {
                        $nq->where('no_rekening', 'like', $like)
                            ->orWhereHas('user', fn ($uq) => $uq->where('nama_lengkap', 'like', $like));
                    });
            });
        }

        return $query->paginate($perPage);
    }

    public function listForNasabah(User $nasabahUser, int $perPage = 15)
    {
        $nasabah = Nasabah::where('user_id', $nasabahUser->id)->firstOrFail();

        return PengajuanPencairan::where('nasabah_id', $nasabah->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
