<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DanaTabunganNasabah extends Model
{
    protected $table = 'dana_tabungan_nasabah';

    protected $fillable = ['total_dana'];

    protected function casts(): array
    {
        return ['total_dana' => 'decimal:2'];
    }

    /**
     * Sinkronisasi dan ambil record tunggal Dana Tabungan Nasabah.
     */
    public static function current(): static
    {
        $record = static::first();
        if (! $record) {
            $total = (float) BukuTabungan::sum('saldo_fix_total');
            $record = static::create(['total_dana' => $total]);
        }

        return $record;
    }

    public static function sinkronkanTotal(): static
    {
        $total = round((float) BukuTabungan::sum('saldo_fix_total'), 2);
        $record = static::first();
        if (! $record) {
            return static::create(['total_dana' => $total]);
        }
        $record->update(['total_dana' => $total]);

        return $record;
    }
}
