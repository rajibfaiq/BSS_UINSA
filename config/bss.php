<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Biaya Pendaftaran Nasabah (Rp)
    |--------------------------------------------------------------------------
    */
    'biaya_pendaftaran' => 10000,

    /*
    |--------------------------------------------------------------------------
    | Ambang Batas Pembentukan Periode Pengepulan Otomatis (kg)
    |--------------------------------------------------------------------------
    */
    'periode_threshold_kg' => 1000.000,

    /*
    |--------------------------------------------------------------------------
    | Masa Berlaku OTP Reset Kata Sandi (menit)
    |--------------------------------------------------------------------------
    */
    'otp_expiry_minutes' => 15,

    /*
    |--------------------------------------------------------------------------
    | Aturan Pemisahan Tugas (Segregation of Duties - NFR-05 / BR-13)
    | Daftar kombinasi peran yang DILARANG dirangkap oleh satu akun.
    |--------------------------------------------------------------------------
    */
    'forbidden_role_combinations' => [
        ['admin', 'ketua'],
        ['admin', 'bendahara'],
        ['admin', 'petugas'],
        ['ketua', 'bendahara'],
        ['ketua', 'petugas'],
        ['bendahara', 'petugas'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Daftar Peran Resmi Sistem
    |--------------------------------------------------------------------------
    */
    'roles' => [
        'nasabah'   => 'Nasabah',
        'petugas'   => 'Petugas Piket',
        'bendahara' => 'Bendahara',
        'ketua'     => 'Ketua BSS',
        'admin'     => 'Admin',
    ],
];

