<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SandiSampah extends Model
{
    protected $table = 'sandi_sampah';

    protected $fillable = [
        'kode',
        'jenis',
        'kategori',
        'harga_acuan',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'harga_acuan' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function setorans()
    {
        return $this->hasMany(SetoranSampah::class, 'sandi_id');
    }

    public function tarifPeriodes()
    {
        return $this->hasMany(PeriodeTarifSandi::class, 'sandi_id');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeAktif($query)
    {
        return $query->where('is_active', true);
    }

    public function digunakanDiTransaksi(): bool
    {
        return $this->setorans()->exists() || $this->tarifPeriodes()->exists();
    }
}
