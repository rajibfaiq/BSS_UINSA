<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\LogImporKeanggotaan;
use App\Models\Nasabah;
use App\Models\User;
use App\Services\SpreadsheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImporKeanggotaanController extends Controller
{
    public const TEMPLATE_HEADERS = [
        'nama_lengkap',
        'email',
        'no_hp',
        'nim_nip_identitas',
        'kategori',
        'alamat',
    ];

    public function downloadTemplate()
    {
        $binary = SpreadsheetService::generateXlsx([
            [
                'title'   => 'Template Keanggotaan',
                'headers' => self::TEMPLATE_HEADERS,
                'rows'    => [
                    ['Siti Aminah', 'siti.aminah@uinsa.ac.id', '081234560001', '09010625088', 'Tenaga Kependidikan', 'Jl. Ahmad Yani No. 117 Surabaya'],
                    ['Budi Santoso', 'budi.santoso@uinsa.ac.id', '081234560002', '09020625099', 'Mahasiswa', 'Surabaya'],
                ],
            ],
        ]);

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template-impor-keanggotaan-bss.xlsx"',
        ]);
    }

    public function preview(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240'],
        ], [
            'file.mimes' => 'Format file tidak didukung. Gunakan berkas CSV atau XLSX sesuai template impor.',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext === 'txt') {
            $ext = 'csv';
        }

        try {
            $rows = SpreadsheetService::parseFile($file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => 'Gagal membaca berkas: ' . $e->getMessage()]);
        }

        if (count($rows) < 2) {
            return back()->withErrors(['file' => 'Berkas tidak berisi data anggota (minimal header + 1 baris data).']);
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
        if (array_slice($header, 0, count(self::TEMPLATE_HEADERS)) !== self::TEMPLATE_HEADERS) {
            return back()->withErrors([
                'file' => 'Susunan kolom tidak sesuai template. Kolom wajib berurutan: ' . implode(', ', self::TEMPLATE_HEADERS),
            ]);
        }

        $existingEmails = User::pluck('email')->map(fn ($e) => strtolower($e))->flip()->all();
        $existingIdentitas = Nasabah::whereNotNull('nim_nip_identitas')
            ->pluck('nim_nip_identitas')
            ->map(fn ($id) => strtolower(trim($id)))
            ->flip()
            ->all();

        $seenEmails = [];
        $seenIdentitas = [];
        $allowedKategori = ['Mahasiswa', 'Dosen', 'Tenaga Kependidikan', 'Umum'];

        $previewRows = [];
        $validCount = 0;
        $invalidCount = 0;

        foreach (array_slice($rows, 1) as $i => $row) {
            $lineNo = $i + 2;
            $nama = trim((string) ($row[0] ?? ''));
            $email = strtolower(trim((string) ($row[1] ?? '')));
            $noHp = trim((string) ($row[2] ?? ''));
            $identitas = trim((string) ($row[3] ?? ''));
            $kategori = trim((string) ($row[4] ?? 'Mahasiswa')) ?: 'Mahasiswa';
            $alamat = trim((string) ($row[5] ?? ''));

            $errors = [];
            if ($nama === '') {
                $errors[] = 'Nama lengkap wajib diisi';
            }
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Format email tidak valid';
            }
            if ($noHp === '') {
                $errors[] = 'No. HP wajib diisi';
            }
            if ($identitas === '') {
                $errors[] = 'NIM/NIP/Identitas wajib diisi';
            }
            if (! in_array($kategori, $allowedKategori, true)) {
                $errors[] = 'Kategori harus Mahasiswa/Dosen/Tenaga Kependidikan/Umum';
            }

            if ($email !== '') {
                if (isset($existingEmails[$email])) {
                    $errors[] = 'Email sudah terdaftar (duplikat DB)';
                } elseif (isset($seenEmails[$email])) {
                    $errors[] = 'Email duplikat dalam file';
                }
                $seenEmails[$email] = true;
            }

            if ($identitas !== '') {
                $idKey = strtolower($identitas);
                if (isset($existingIdentitas[$idKey])) {
                    $errors[] = 'NIM/NIP/Identitas sudah terdaftar (duplikat DB)';
                } elseif (isset($seenIdentitas[$idKey])) {
                    $errors[] = 'NIM/NIP/Identitas duplikat dalam file';
                }
                $seenIdentitas[$idKey] = true;
            }

            $isValid = empty($errors);
            if ($isValid) {
                $validCount++;
            } else {
                $invalidCount++;
            }

            $previewRows[] = [
                'baris'             => $lineNo,
                'nama_lengkap'      => $nama,
                'email'             => $email,
                'no_hp'             => $noHp,
                'nim_nip_identitas' => $identitas,
                'kategori'          => $kategori,
                'alamat'            => $alamat,
                'valid'             => $isValid,
                'error'             => implode('; ', $errors),
            ];
        }

        session([
            'impor_preview' => [
                'nama_file'     => $file->getClientOriginalName(),
                'total_baris'   => count($previewRows),
                'valid_count'   => $validCount,
                'invalid_count' => $invalidCount,
                'rows'          => $previewRows,
            ],
        ]);

        return redirect('/portal/admin/impor')->with(
            'success',
            "Pemeriksaan file selesai: {$validCount} baris valid, {$invalidCount} baris duplikat/tidak valid. Tinjau lalu klik Konfirmasi Impor untuk menyimpan."
        );
    }

    public function confirm(Request $request)
    {
        $preview = session('impor_preview');
        if (! $preview || empty($preview['rows'])) {
            return back()->withErrors(['impor' => 'Tidak ada hasil pemeriksaan impor yang siap dikonfirmasi.']);
        }

        $result = DB::transaction(function () use ($preview) {
            $berhasil = 0;
            $gagal = 0;
            $ringkasanError = [];

            foreach ($preview['rows'] as $row) {
                if (! $row['valid']) {
                    $gagal++;
                    $ringkasanError[] = "Baris {$row['baris']} ({$row['email']}): {$row['error']}";
                    continue;
                }

                // Re-check uniqueness inside transaction
                if (User::where('email', $row['email'])->exists()) {
                    $gagal++;
                    $ringkasanError[] = "Baris {$row['baris']} ({$row['email']}): Email sudah terdaftar";
                    continue;
                }

                $user = User::create([
                    'nama_lengkap'  => $row['nama_lengkap'],
                    'email'         => $row['email'],
                    'password_hash' => Hash::make(Str::random(16)),
                    'role'          => 'nasabah',
                    'status_akun'   => 'Aktif',
                ]);

                $nasabah = Nasabah::create([
                    'user_id'           => $user->id,
                    'no_rekening'       => Nasabah::generateNoRekening(),
                    'nim_nip_identitas' => $row['nim_nip_identitas'],
                    'kategori'          => $row['kategori'],
                    'no_hp'             => $row['no_hp'],
                    'alamat'            => $row['alamat'],
                    'tanggal_bergabung' => now()->toDateString(),
                ]);

                BukuTabungan::create([
                    'nasabah_id'               => $nasabah->id,
                    'saldo_fix_total'          => 0,
                    'saldo_tertahan_pencairan' => 0,
                    'saldo_tersedia'           => 0,
                    'updated_at'               => now(),
                ]);

                $berhasil++;
            }

            $log = LogImporKeanggotaan::create([
                'nama_file'         => $preview['nama_file'],
                'total_baris'       => $preview['total_baris'],
                'berhasil_disimpan' => $berhasil,
                'gagal_duplikat'    => $gagal,
                'ringkasan_error'   => $ringkasanError,
                'diimpor_oleh'      => auth()->id(),
                'created_at'        => now(),
            ]);

            AuditLog::catat(
                auth()->user(),
                'Impor data keanggotaan',
                'log_impor_keanggotaan',
                $log->id,
                null,
                [
                    'nama_file'         => $preview['nama_file'],
                    'total_baris'       => $preview['total_baris'],
                    'berhasil_disimpan' => $berhasil,
                    'gagal_duplikat'    => $gagal,
                ]
            );

            return ['berhasil' => $berhasil, 'gagal' => $gagal];
        });

        session()->forget('impor_preview');

        return redirect('/portal/admin/impor')->with(
            'success',
            "Impor selesai: {$result['berhasil']} anggota berhasil disimpan, {$result['gagal']} baris ditolak."
        );
    }

    public function cancel()
    {
        session()->forget('impor_preview');
        return redirect('/portal/admin/impor')->with('success', 'Pratinjau impor dibatalkan. Tidak ada data yang disimpan.');
    }
}

