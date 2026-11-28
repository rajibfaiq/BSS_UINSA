<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nasabah extends Model
{
    protected $table = 'nasabah';

    protected $fillable = [
        'user_id',
        'no_rekening',
        'nim_nip_identitas',
        'kategori',
        'no_hp',
        'alamat',
        'tanggal_bergabung',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_bergabung' => 'date',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bukuTabungan()
    {
        return $this->hasOne(BukuTabungan::class, 'nasabah_id');
    }

    public function setorans()
    {
        return $this->hasMany(SetoranSampah::class, 'nasabah_id');
    }

    public function pencairans()
    {
        return $this->hasMany(PengajuanPencairan::class, 'nasabah_id');
    }

    public function koreksis()
    {
        return $this->hasMany(KoreksiTabungan::class, 'nasabah_id');
    }

    /**
     * Generate nomor rekening unik: BSS-YYYY-XXXX
     */
    public static function generateNoRekening(): string
    {
        $year = date('Y');
        $last = static::where('no_rekening', 'like', "BSS-$year-%")
            ->orderByDesc('no_rekening')
            ->value('no_rekening');

        $seq = $last ? (int) substr($last, -4) + 1 : 1;
        return sprintf('BSS-%s-%04d', $year, $seq);
    }
}
