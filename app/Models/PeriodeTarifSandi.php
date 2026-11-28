<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodeTarifSandi extends Model
{
    protected $table = 'periode_tarif_sandi';

    public $timestamps = false;

    protected $fillable = [
        'periode_id',
        'sandi_id',
        'total_berat_sandi_kg',
        'harga_acuan_periode',
        'tarif_margin_per_kg',
        'harga_fix_per_kg',
    ];

    protected $casts = [
        'total_berat_sandi_kg' => 'decimal:3',
        'harga_acuan_periode' => 'decimal:2',
        'tarif_margin_per_kg' => 'decimal:2',
        'harga_fix_per_kg' => 'decimal:2',
    ];

    public function periode()
    {
        return $this->belongsTo(PeriodePengepulan::class, 'periode_id');
    }

    public function sandi()
    {
        return $this->belongsTo(SandiSampah::class, 'sandi_id');
    }

    public function hitungHargaFix(): void
    {
        if ($this->tarif_margin_per_kg === null) {
            $this->harga_fix_per_kg = null;
        } else {
            $this->harga_fix_per_kg = round((float) $this->harga_acuan_periode - (float) $this->tarif_margin_per_kg, 2);
        }
        $this->save();
    }
}
