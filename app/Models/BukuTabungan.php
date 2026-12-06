<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BukuTabungan extends Model
{
    protected $table = 'buku_tabungan';

    public $timestamps = false;

        protected $fillable = [
        'nasabah_id',
        'saldo_fix_total',
        'saldo_tertahan_pencairan',
        'saldo_tersedia',
        'created_at', 
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'saldo_fix_total' => 'decimal:2',
            'saldo_tertahan_pencairan' => 'decimal:2',
            'saldo_tersedia' => 'decimal:2',
            'created_at' => 'datetime', 
            'updated_at' => 'datetime',
        ];
    }

    public function nasabah()
    {
        return $this->belongsTo(Nasabah::class, 'nasabah_id');
    }

    /**
     * Recalculate saldo_tersedia = saldo_fix_total - saldo_tertahan_pencairan
     */
    public function hitungUlangSaldo(): void
    {
        $this->saldo_tersedia = (float) $this->saldo_fix_total - (float) $this->saldo_tertahan_pencairan;
        $this->updated_at = now();
        $this->save();
    }
}
