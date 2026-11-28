<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'secondary_role')) {
                $table->string('secondary_role', 20)->nullable()->after('role');
            }
        });

        Schema::table('nasabah', function (Blueprint $table) {
            if (! Schema::hasColumn('nasabah', 'kategori')) {
                $table->string('kategori', 40)->default('Mahasiswa')->after('nim_nip_identitas');
            }
        });

        Schema::table('pendaftaran_nasabah', function (Blueprint $table) {
            if (! Schema::hasColumn('pendaftaran_nasabah', 'kategori')) {
                $table->string('kategori', 40)->default('Mahasiswa')->after('nim_nip_identitas');
            }
            if (! Schema::hasColumn('pendaftaran_nasabah', 'metode_pembayaran')) {
                $table->string('metode_pembayaran', 30)->default('Transfer')->after('password_hash');
            }
        });

        Schema::table('pengajuan_pencairan', function (Blueprint $table) {
            if (! Schema::hasColumn('pengajuan_pencairan', 'kode_pengajuan')) {
                $table->string('kode_pengajuan', 20)->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('pengajuan_pencairan', 'metode')) {
                $table->string('metode', 30)->default('Tunai di loket')->after('nominal');
            }
            if (! Schema::hasColumn('pengajuan_pencairan', 'catatan')) {
                $table->text('catatan')->nullable()->after('metode');
            }
        });

        Schema::table('periode_pengepulan', function (Blueprint $table) {
            if (! Schema::hasColumn('periode_pengepulan', 'total_nota')) {
                $table->decimal('total_nota', 14, 2)->nullable()->after('total_margin_bss');
            }
            if (! Schema::hasColumn('periode_pengepulan', 'total_selisih_kg')) {
                $table->decimal('total_selisih_kg', 12, 3)->nullable()->after('total_nota');
            }
            if (! Schema::hasColumn('periode_pengepulan', 'bukti_nota_path')) {
                $table->string('bukti_nota_path', 255)->nullable()->after('total_selisih_kg');
            }
            if (! Schema::hasColumn('periode_pengepulan', 'catatan_nota')) {
                $table->text('catatan_nota')->nullable()->after('bukti_nota_path');
            }
            if (! Schema::hasColumn('periode_pengepulan', 'nota_diinput_oleh')) {
                $table->foreignId('nota_diinput_oleh')->nullable()->after('catatan_nota')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('periode_pengepulan', 'nota_diinput_at')) {
                $table->dateTime('nota_diinput_at')->nullable()->after('nota_diinput_oleh');
            }
        });

        Schema::table('setoran_sampah', function (Blueprint $table) {
            if (! Schema::hasColumn('setoran_sampah', 'void_oleh')) {
                $table->foreignId('void_oleh')->nullable()->after('void_at')->constrained('users')->nullOnDelete();
            }
        });

        if (! Schema::hasTable('dana_tabungan_nasabah')) {
            Schema::create('dana_tabungan_nasabah', function (Blueprint $table) {
                $table->id();
                $table->decimal('total_dana', 14, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('riwayat_dana_tabungan')) {
            Schema::create('riwayat_dana_tabungan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nasabah_id')->constrained('nasabah')->onDelete('cascade');
                $table->string('jenis', 20); // Kredit, Debet, Koreksi
                $table->decimal('nominal', 14, 2);
                $table->decimal('saldo_sebelum', 14, 2)->default(0);
                $table->decimal('saldo_sesudah', 14, 2)->default(0);
                $table->string('keterangan', 255);
                $table->string('referensi_tipe', 40)->nullable();
                $table->integer('referensi_id')->nullable();
                $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_dana_tabungan');
        Schema::dropIfExists('dana_tabungan_nasabah');
    }
};

