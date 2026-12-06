<?php

return [
    'registration_fee' => (int) env('BSS_REGISTRATION_FEE', 10000),

    'period_threshold_kg' => (string) env('BSS_PERIOD_THRESHOLD_KG', '1000.000'),

    'forbidden_role_combinations' => [
        ['admin', 'ketua'],
    ],

    'otp_ttl_minutes' => (int) env('OTP_TTL_MINUTES', 10),

    'pencairan_code_ttl_days' => (int) env('BSS_PENCAIRAN_CODE_TTL_DAYS', 7),

    'roles' => [
        'nasabah',
        'petugas_piket',
        'bendahara',
        'ketua',
        'admin',
    ],

    'upload' => [
        'disk' => env('BSS_PRIVATE_DISK', 'local'),
        'max_kb' => (int) env('BSS_UPLOAD_MAX_KB', 2048),
        'allowed_mimes' => ['jpg', 'jpeg', 'png', 'pdf'],
    ],
];
