<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\SandiSampah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SandiController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'kode'        => ['required', 'string', 'max:10', 'unique:sandi_sampah,kode'],
            'jenis'       => ['required', 'string', 'max:50'],
            'kategori'    => ['required', 'in:Kertas,Plastik,Logam,Kaca,Lainnya'],
            'harga_acuan' => ['required', 'numeric', 'gt:0'],
        ], [
            'kode.unique'    => 'Kode sandi sudah terdaftar.',
            'harga_acuan.gt' => 'Harga acuan harus lebih dari Rp 0.',
        ]);

        DB::transaction(function () use ($data) {
            $sandi = SandiSampah::create([
                'kode'        => strtoupper(trim($data['kode'])),
                'jenis'       => trim($data['jenis']),
                'kategori'    => $data['kategori'],
                'harga_acuan' => round((float) $data['harga_acuan'], 2),
                'is_active'   => true,
                'updated_by'  => auth()->id(),
            ]);

            AuditLog::catat(
                auth()->user(),
                'Tambah sandi dan harga acuan',
                'sandi_sampah',
                $sandi->id,
                null,
                $sandi->toArray()
            );
        });

        return back()->with('success', "Sandi {$data['kode']} berhasil ditambahkan.");
    }

    public function update(Request $request, int $id)
    {
        $sandi = SandiSampah::findOrFail($id);

        $data = $request->validate([
            'jenis'       => ['required', 'string', 'max:50'],
            'kategori'    => ['required', 'in:Kertas,Plastik,Logam,Kaca,Lainnya'],
            'harga_acuan' => ['required', 'numeric', 'gt:0'],
            'is_active'   => ['nullable', 'boolean'],
        ], [
            'harga_acuan.gt' => 'Harga acuan harus lebih dari Rp 0.',
        ]);

        DB::transaction(function () use ($sandi, $data) {
            $before = $sandi->toArray();

            $sandi->update([
                'jenis'       => trim($data['jenis']),
                'kategori'    => $data['kategori'],
                'harga_acuan' => round((float) $data['harga_acuan'], 2),
                'is_active'   => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $sandi->is_active,
                'updated_by'  => auth()->id(),
            ]);

            AuditLog::catat(
                auth()->user(),
                'Ubah sandi dan harga acuan',
                'sandi_sampah',
                $sandi->id,
                $before,
                $sandi->fresh()->toArray()
            );
        });

        return back()->with('success', "Sandi {$sandi->kode} berhasil diperbarui. Nilai transaksi historis tetap menggunakan snapshot sebelumnya.");
    }

    public function destroy(int $id)
    {
        $sandi = SandiSampah::findOrFail($id);

        if ($sandi->digunakanDiTransaksi()) {
            DB::transaction(function () use ($sandi) {
                $before = $sandi->toArray();
                $sandi->update([
                    'is_active'  => false,
                    'updated_by' => auth()->id(),
                ]);

                AuditLog::catat(
                    auth()->user(),
                    'Nonaktifkan sandi sampah',
                    'sandi_sampah',
                    $sandi->id,
                    $before,
                    $sandi->fresh()->toArray(),
                    'Sandi sudah digunakan dalam transaksi historis sehingga tidak dihapus permanen.'
                );
            });

            return back()->with('success', "Sandi {$sandi->kode} dinonaktifkan (penghapusan permanen dicegah karena sudah digunakan transaksi).");
        }

        DB::transaction(function () use ($sandi) {
            $before = $sandi->toArray();
            AuditLog::catat(auth()->user(), 'Hapus sandi sampah', 'sandi_sampah', $sandi->id, $before, null);
            $sandi->delete();
        });

        return back()->with('success', "Sandi {$sandi->kode} berhasil dihapus.");
    }
}
