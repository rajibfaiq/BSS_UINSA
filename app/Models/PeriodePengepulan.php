<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodePengepulan extends Model
{
    protected $table = 'periode_pengepulan';

    public $timestamps = false;

    protected $fillable = [
        'kode_periode',
        'tanggal_mulai',
        'tanggal_terbentuk',
        'tanggal_final',
        'total_berat_kg',
        'total_nilai_kotor',
        'total_hak_nasabah',
        'total_margin_bss',
        'total_nota',
        'total_selisih_kg',
        'bukti_nota_path',
        'catatan_nota',
        'nota_diinput_oleh',
        'nota_diinput_at',
        'status',
        'difinalisasi_oleh',
        'created_at',
    ];

    protected $casts = [
        'tanggal_mulai' => 'datetime',
        'tanggal_terbentuk' => 'datetime',
        'tanggal_final' => 'datetime',
        'nota_diinput_at' => 'datetime',
        'total_berat_kg' => 'decimal:3',
        'total_nilai_kotor' => 'decimal:2',
        'total_hak_nasabah' => 'decimal:2',
        'total_margin_bss' => 'decimal:2',
        'total_nota' => 'decimal:2',
        'total_selisih_kg' => 'decimal:3',
        'created_at' => 'datetime',
    ];

    public function tarifSandis()
    {
        return $this->hasMany(PeriodeTarifSandi::class, 'periode_id');
    }

    public function setorans()
    {
        return $this->hasMany(SetoranSampah::class, 'periode_id');
    }

    public function difinalisasiOleh()
    {
        return $this->belongsTo(User::class, 'difinalisasi_oleh');
    }

    public function notaDiinputOleh()
    {
        return $this->belongsTo(User::class, 'nota_diinput_oleh');
    }

    public function isFinal(): bool
    {
        return $this->status === 'Final';
    }

    public function semuaTarifValid(): bool
    {
        if ($this->tarifSandis()->count() === 0) {
            return false;
        }

        return $this->tarifSandis()
            ->where(function ($q) {
                $q->whereNull('tarif_margin_per_kg')
                  ->orWhere('tarif_margin_per_kg', '<', 0)
                  ->orWhereColumn('tarif_margin_per_kg', '>', 'harga_acuan_periode');
            })
            ->doesntExist();
    }

    public static function generateKodePeriode(): string
    {
        $prefix = 'PG-' . date('Y-m-');
        $seq = static::count() + 1;
        do {
            $kode = $prefix . str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
            $seq++;
        } while (static::where('kode_periode', $kode)->exists());

        return $kode;
    }
}
