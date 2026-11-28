<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SetoranSampah extends Model
{
    protected $table = 'setoran_sampah';

    public $timestamps = false;

    protected $fillable = [
        'kode_nota',
        'nasabah_id',
        'petugas_id',
        'sandi_id',
        'periode_id',
        'tanggal_setor',
        'berat_kg',
        'harga_acuan_snapshot',
        'estimasi_nilai',
        'harga_fix_snapshot',
        'nilai_fix',
        'status',
        'alasan_void',
        'void_at',
        'void_oleh',
        'created_at',
    ];

    protected $casts = [
        'tanggal_setor' => 'datetime',
        'berat_kg' => 'decimal:3',
        'harga_acuan_snapshot' => 'decimal:2',
        'estimasi_nilai' => 'decimal:2',
        'harga_fix_snapshot' => 'decimal:2',
        'nilai_fix' => 'decimal:2',
        'void_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function nasabah()
    {
        return $this->belongsTo(Nasabah::class, 'nasabah_id');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function sandi()
    {
        return $this->belongsTo(SandiSampah::class, 'sandi_id');
    }

    public function periode()
    {
        return $this->belongsTo(PeriodePengepulan::class, 'periode_id');
    }

    public function voidOleh()
    {
        return $this->belongsTo(User::class, 'void_oleh');
    }

    public function scopeAktif($query)
    {
        return $query->where('status', '!=', 'Void');
    }

    public function bisaDiVoid(): bool
    {
        return $this->status === 'Tercatat';
    }

    public static function generateKodeNota(): string
    {
        $prefix = 'ST-' . date('ymd');
        $seq = static::where('kode_nota', 'like', $prefix . '%')->count() + 1;
        do {
            $kode = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $seq++;
        } while (static::where('kode_nota', $kode)->exists());

        return $kode;
    }
}
