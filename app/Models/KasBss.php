<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KasBss extends Model
{
    protected $table = 'kas_bss';

    public $timestamps = false;

    protected $fillable = [
        'tanggal_transaksi',
        'jenis_arus',
        'kategori_kas',
        'nominal',
        'saldo_berjalan',
        'keterangan',
        'referensi_tipe',
        'referensi_id',
        'is_locked',
        'dicatat_oleh',
        'created_at',
    ];

    protected $casts = [
        'tanggal_transaksi' => 'date',
        'nominal' => 'decimal:2',
        'saldo_berjalan' => 'decimal:2',
        'is_locked' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function dicatatOleh()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public static function hitungSaldo(): float
    {
        $masuk = (float) static::where('jenis_arus', 'Pemasukan')->sum('nominal');
        $keluar = (float) static::where('jenis_arus', 'Pengeluaran')->sum('nominal');
        return round($masuk - $keluar, 2);
    }

    /**
     * Hitung ulang saldo_berjalan seluruh transaksi Kas BSS secara kronologis (FR-22).
     */
    public static function hitungUlangSaldoBerjalan(): void
    {
        $rows = static::orderBy('tanggal_transaksi')->orderBy('id')->get();
        $running = 0.0;
        foreach ($rows as $row) {
            if ($row->jenis_arus === 'Pemasukan') {
                $running = round($running + (float) $row->nominal, 2);
            } else {
                $running = round($running - (float) $row->nominal, 2);
            }
            if ((float) $row->saldo_berjalan !== $running) {
                $row->saldo_berjalan = $running;
                $row->save();
            }
        }
    }
}
