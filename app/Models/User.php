<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'nama_lengkap',
        'email',
        'password_hash',
        'role',
        'secondary_role',
        'status_akun',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    /**
     * Override password column for Laravel Authentication.
     */
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName()
    {
        return 'password_hash';
    }

    /**
     * Accessor for name alias.
     */
    public function getNameAttribute()
    {
        return $this->nama_lengkap;
    }

    // ===== Relationships =====

    public function nasabah()
    {
        return $this->hasOne(Nasabah::class, 'user_id');
    }

    public function setoransSebagaiPetugas()
    {
        return $this->hasMany(SetoranSampah::class, 'petugas_id');
    }

    public function pendaftaransDiverifikasi()
    {
        return $this->hasMany(PendaftaranNasabah::class, 'diverifikasi_oleh');
    }

    public function pencairansDiproses()
    {
        return $this->hasMany(PengajuanPencairan::class, 'diproses_oleh');
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }

    // ===== Helpers =====

    public function isAktif(): bool
    {
        return $this->status_akun === 'Aktif';
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true)
            || ($this->secondary_role && in_array($this->secondary_role, $roles, true));
    }

    /**
     * Validasi aturan pemisahan tugas (NFR-05 / BR-13).
     */
    public static function melanggarPemisahanTugas(string $primaryRole, ?string $secondaryRole): bool
    {
        if (! $secondaryRole || $secondaryRole === $primaryRole) {
            return false;
        }

        foreach (config('bss.forbidden_role_combinations', []) as $pair) {
            if (in_array($primaryRole, $pair, true) && in_array($secondaryRole, $pair, true)) {
                return true;
            }
        }

        return false;
    }
}
