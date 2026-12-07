<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Fix panjang status setoran (Sudah Dikepulkan = 16 chars)
        DB::statement("ALTER TABLE `setoran_sampah` MODIFY `status` VARCHAR(20) NOT NULL DEFAULT 'Tercatat'");

        // 2. Fix panjang jenis arus kas (Pengeluaran = 11 chars)
        DB::statement("ALTER TABLE `kas_bss` MODIFY `jenis_arus` VARCHAR(20) NOT NULL");

        // 3. Tambahkan kolom created_at di buku_tabungan
        if (!Schema::hasColumn('buku_tabungan', 'created_at')) {
            Schema::table('buku_tabungan', function (Blueprint $table) {
                $table->timestamp('created_at')->nullable()->after('updated_at');
            });
        }

        // 4. Cegah duplikasi buku tabungan (1 Nasabah = 1 Buku)
        $indexBuku = DB::select("SHOW INDEX FROM `buku_tabungan` WHERE Key_name = 'buku_tabungan_nasabah_id_unique'");
        if (empty($indexBuku)) {
            Schema::table('buku_tabungan', function (Blueprint $table) {
                $table->unique('nasabah_id', 'buku_tabungan_nasabah_id_unique');
            });
        }

        // 5. Samakan tipe kolom referensi menjadi BIGINT UNSIGNED
        DB::statement("ALTER TABLE `audit_log` MODIFY `record_id` BIGINT UNSIGNED NULL");
        DB::statement("ALTER TABLE `kas_bss` MODIFY `referensi_id` BIGINT UNSIGNED NULL");

        // Instalasi baru tidak pernah membuat riwayat_dana_tabungan.
        // Tabel penggantinya, mutasi_dana_tabungan, dibuat migrasi berikutnya
        // dengan referensi_id BIGINT UNSIGNED NULL sejak awal.
        if (Schema::hasTable('riwayat_dana_tabungan')) {
            DB::statement("ALTER TABLE `riwayat_dana_tabungan` MODIFY `referensi_id` BIGINT UNSIGNED NULL");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('riwayat_dana_tabungan')) {
            DB::statement("ALTER TABLE `riwayat_dana_tabungan` MODIFY `referensi_id` INT NULL");
        }
        DB::statement("ALTER TABLE `kas_bss` MODIFY `referensi_id` INT NULL");
        DB::statement("ALTER TABLE `audit_log` MODIFY `record_id` INT NULL");

        $indexBuku = DB::select("SHOW INDEX FROM `buku_tabungan` WHERE Key_name = 'buku_tabungan_nasabah_id_unique'");
        if (!empty($indexBuku)) {
            Schema::table('buku_tabungan', function (Blueprint $table) {
                $table->dropUnique('buku_tabungan_nasabah_id_unique');
            });
        }

        if (Schema::hasColumn('buku_tabungan', 'created_at')) {
            Schema::table('buku_tabungan', function (Blueprint $table) {
                $table->dropColumn('created_at');
            });
        }

        DB::statement("ALTER TABLE `kas_bss` MODIFY `jenis_arus` VARCHAR(10) NOT NULL");
        DB::statement("ALTER TABLE `setoran_sampah` MODIFY `status` VARCHAR(15) NOT NULL DEFAULT 'Tercatat'");
    }
};