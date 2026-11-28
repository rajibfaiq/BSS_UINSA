<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendaftaranNasabah extends Model
{
    protected $table = 'pendaftaran_nasabah';

    public $timestamps = false;

    protected $fillable = [
        'nama_lengkap',
        'email',
        'no_hp',
        'nim_nip_identitas',
        'kategori',
        'alamat',
        'password_hash',
        'metode_pembayaran',
        'bukti_bayar_path',
        'status_pendaftaran',
        'alasan_penolakan',
        'diverifikasi_oleh',
        'diverifikasi_at',
        'created_at',
    ];

    protected $casts = [
        'diverifikasi_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}
