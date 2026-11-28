<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanPencairan extends Model
{
    protected $table = 'pengajuan_pencairan';

    public $timestamps = false;

    protected $fillable = [
        'kode_pengajuan',
        'nasabah_id',
        'nominal',
        'metode',
        'catatan',
        'status',
        'kode_verifikasi',
        'alasan_penolakan',
        'diproses_oleh',
        'disetujui_at',
        'selesai_at',
        'created_at',
    ];

    public static function generateKodePengajuan(): string
    {
        $last = static::orderByDesc('id')->value('id') ?? 0;
        return sprintf('PC-%04d', $last + 1);
    }

    protected $casts = [
        'nominal' => 'decimal:2',
        'disetujui_at' => 'datetime',
        'selesai_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function nasabah()
    {
        return $this->belongsTo(Nasabah::class, 'nasabah_id');
    }

    public function diprosesOleh()
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public static function generateKodeVerifikasi(): string
    {
        do {
            $kode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (static::where('kode_verifikasi', $kode)->exists());

        return $kode;
    }
}
