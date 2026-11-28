<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatDanaTabungan extends Model
{
    protected $table = 'riwayat_dana_tabungan';

    public $timestamps = false;

    protected $fillable = [
        'nasabah_id',
        'jenis',
        'nominal',
        'saldo_sebelum',
        'saldo_sesudah',
        'keterangan',
        'referensi_tipe',
        'referensi_id',
        'dibuat_oleh',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'saldo_sebelum' => 'decimal:2',
            'saldo_sesudah' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function nasabah()
    {
        return $this->belongsTo(Nasabah::class, 'nasabah_id');
    }

    public function dibuatOleh()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
