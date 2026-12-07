@php
    $publicPrices = [
        ['A01', 'Kardus', 'Kertas', 'Rp 1.000/kg', '1 Juni 2025'],
        ['A04', 'Kertas HVS', 'Kertas', 'Rp 1.500/kg', '1 Juni 2025'],
        ['B03', 'Botol PET', 'Plastik', 'Rp 2.500/kg', '1 Juni 2025'],
        ['C02', 'Kaleng Aluminium', 'Logam', 'Rp 8.000/kg', '1 Juni 2025'],
    ];

    $roleKey = explode('/', $path)[1] ?? '';
    $roles = [
        'nasabah' => [
            'name' => 'Alya Rahma',
            'initials' => 'AR',
            'label' => 'Nasabah',
            'menu' => [
                ['Dashboard', '/portal/nasabah/dashboard'],
                ['Buku Tabungan', '/portal/nasabah/buku-tabungan'],
                ['Pencairan Saldo', '/portal/nasabah/pencairan'],
                ['Sandi dan Harga', '/portal/nasabah/harga-acuan'],
                ['Profil Saya', '/portal/nasabah/profil'],
            ],
        ],
        'petugas_piket' => [
            'name' => 'Fikri Ramadhan',
            'initials' => 'FR',
            'label' => 'Petugas Piket',
            'menu' => [
                ['Dashboard', '/portal/petugas_piket/dashboard'],
                ['Input Setoran', '/portal/petugas_piket/input-setoran'],
                ['Riwayat Setoran', '/portal/petugas_piket/riwayat-setoran'],
                ['Sandi dan Harga', '/portal/petugas_piket/harga-acuan'],
            ],
        ],
        'bendahara' => [
            'name' => 'Nabila Putri',
            'initials' => 'NP',
            'label' => 'Bendahara',
            'menu' => [
                ['Dashboard', '/portal/bendahara/dashboard'],
                ['Pendaftaran · 12', '/portal/bendahara/pendaftaran'],
                ['Sandi dan Harga', '/portal/bendahara/harga-acuan'],
                ['Periode Pengepulan', '/portal/bendahara/periode'],
                ['Pencairan', '/portal/bendahara/pencairan'],
                ['Buku Tabungan', '/portal/bendahara/buku-tabungan'],
                ['Kas BSS', '/portal/bendahara/kas'],
                ['Impor Data', '/portal/bendahara/impor'],
                ['Rekap & Laporan', '/portal/bendahara/laporan'],
            ],
        ],
        'admin' => [
            'name' => 'Dimas Akbar',
            'initials' => 'DA',
            'label' => 'Admin',
            'menu' => [
                ['Dashboard', '/portal/admin/dashboard'],
                ['Sandi dan Harga', '/portal/admin/harga-acuan'],
                ['Pengguna & Peran', '/portal/admin/pengguna'],
                ['Buku Tabungan Nasabah', '/portal/admin/buku-tabungan'],
                ['Impor Data Keanggotaan', '/portal/admin/impor'],
                ['Log Aktivitas', '/portal/admin/audit'],
            ],
        ],
        'ketua' => [
            'name' => 'Dr. Ahmad Fauzan',
            'initials' => 'DA',
            'label' => 'Ketua',
            'menu' => [
                ['Dashboard', '/portal/ketua/dashboard'],
                ['Pengesahan Periode', '/portal/ketua/pengesahan'],
                ['Buku Tabungan', '/portal/ketua/buku-tabungan'],
                ['Sandi dan Harga', '/portal/ketua/harga-acuan'],
                ['Buku Kas BSS', '/portal/ketua/buku-kas'],
                ['Rekap & Laporan', '/portal/ketua/laporan'],
                ['Audit Log', '/portal/ketua/audit'],
            ],
        ],
    ];

    $dashboardData = [
        'nasabah' => [
            'title' => 'Dashboard Nasabah',
            'description' => 'Ringkasan saldo dan aktivitas tabungan Anda.',
            'metrics' => [
                ['Saldo Rupiah Fix', 'Rp 125.000', 'Nilai yang sudah pasti'],
                ['Saldo Ditahan', 'Rp 25.000', 'Pengajuan belum dibayar'],
                ['Saldo Tersedia', 'Rp 100.000', 'Saldo Fix dikurangi saldo ditahan'],
                ['Sampah Menunggu Setoran', '42,50 kg', 'Estimasi Rupiah: Rp48.500,-'],
            ],
            'activity' => [
                ['Setoran kardus tercatat', '2,50 kg · Estimasi Rp 2.500', 'Menunggu'],
                ['Periode Mei II disahkan', 'Nilai pasti masuk ke Saldo Fix', 'Final'],
                ['Pencairan PC-0042', 'Rp 25.000 melalui transfer', 'Dibayar'],
            ],
        ],
        'petugas_piket' => [
            'title' => 'Dashboard Petugas',
            'description' => 'Pantau pelayanan dan setoran yang Anda catat hari ini.',
            'metrics' => [
                ['Setoran Hari Ini', '8', 'Transaksi berhasil dicatat'],
                ['Total Berat', '24,80 kg', 'Akumulasi hari ini'],
                ['Menunggu Pengepulan', '18', 'Setoran belum terkunci'],
                ['Perlu Diperiksa', '2', 'Data membutuhkan perhatian'],
            ],
            'activity' => [
                ['ST-240601 · Alya Rahma', 'Kardus · 2,50 kg', 'Menunggu'],
                ['ST-240600 · M. Iqbal', 'Campuran · 5,20 kg', 'Menunggu'],
                ['ST-240598 · Siti Aminah', 'Botol PET · 1,80 kg', 'Terkunci'],
            ],
        ],
        'bendahara' => [
            'title' => 'Dashboard Bendahara',
            'description' => 'Tugas verifikasi dan ringkasan operasional yang perlu ditindaklanjuti.',
            'metrics' => [
                ['Pendaftaran', '12', 'Menunggu verifikasi'],
                ['Periode Berjalan', '1', 'Draf Juni II 2025'],
                ['Pencairan', '5', 'Perlu ditindaklanjuti'],
                ['Saldo Kas BSS', 'Rp 3.385.000', 'Posisi kas tercatat'],
            ],
            'activity' => [
                ['Verifikasi Rizka Amalia', 'Bukti pembayaran telah diunggah', 'Periksa'],
                ['Pencairan PC-0051', 'Alya Rahma · Rp 50.000', 'Diajukan'],
                ['Periode Juni I 2025', 'Menunggu keputusan Ketua', 'Diajukan'],
            ],
        ],
        'admin' => [
            'title' => 'Dashboard Admin',
            'description' => 'Status master data, pengguna, parameter, dan aktivitas administrasi.',
            'metrics' => [
                ['Pengguna Aktif', '248', 'Seluruh peran'],
                ['Master Sandi', '55', '52 aktif, 3 nonaktif'],
                ['Anomali Impor', '7', 'Perlu ditinjau'],
                ['Aktivitas Hari Ini', '24', 'Perubahan tercatat'],
            ],
            'activity' => [
                ['Impor arsip 2020', '7 baris ditandai anomali', 'Periksa'],
                ['Pengguna USR-0182', 'Akun diaktifkan oleh Admin', 'Selesai'],
                ['Parameter kapasitas', 'Diperbarui 2 jam lalu', 'Tercatat'],
            ],
        ],
        'ketua' => [
            'title' => 'Dashboard Ketua',
            'description' => 'Periode menunggu pengesahan dan ringkasan pemantauan operasional.',
            'metrics' => [
                ['Menunggu Pengesahan', '1', 'Juni I 2025'],
                ['Setoran Bulan Ini', '50', '129,20 kg tercatat'],
                ['Posisi Kas', 'Rp 3.385.000', 'Data terakhir tercatat'],
                ['Periode Final', '10', 'Tahun berjalan'],
            ],
            'activity' => [
                ['Periode Juni I 2025', 'Nota Rp 1.850.000 · Selisih 0,80 kg', 'Tinjau'],
                ['Laporan Mei 2025', 'Rekap bulanan telah Final', 'Tersedia'],
                ['Posisi kas BSS', 'Terakhir diperbarui hari ini', 'Tercatat'],
            ],
        ],
    ];

    $tablePages = [
        'portal/nasabah/buku-tabungan' => [
            'title' => 'Buku Tabungan Digital', 'role' => 'Nasabah',
            'description' => 'Cari, filter per kategori, dan buka rincian transaksi Anda.',
            'headers' => ['ID Setoran', 'Tanggal', 'Sandi', 'Kategori', 'Berat', 'Estimasi', 'Status'],
            'rows' => [
                ['ST-240601', '12 Jun 2025', 'A01', 'Kertas', '2,50 kg', 'Rp 2.500', 'Menunggu pengepulan'],
                ['ST-240598', '10 Jun 2025', 'B03', 'Plastik', '1,80 kg', 'Rp 4.500', 'Terkunci'],
                ['ST-240571', '04 Jun 2025', 'A04', 'Kertas', '3,20 kg', 'Rp 4.800', 'Sudah dikepulkan'],
            ],
        ],
        'portal/nasabah/harga-acuan' => [
            'title' => 'Sandi dan Harga', 'role' => 'Nasabah',
            'description' => 'Daftar jenis, kategori, kode, dan harga sampah.',
            'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga'],
            'rows' => [['Kardus', 'Kertas', 'A01', 'Rp 1.000/kg'], ['Kertas HVS', 'Kertas', 'A04', 'Rp 1.500/kg'], ['Botol PET', 'Plastik', 'B03', 'Rp 2.500/kg'], ['Kaleng Aluminium', 'Logam', 'C02', 'Rp 8.000/kg']],
        ],
        'portal/petugas_piket/riwayat-setoran' => [
            'title' => 'Riwayat Setoran', 'role' => 'Petugas Piket',
            'description' => 'Setoran yang dibuat dan dapat Anda akses.',
            'headers' => ['ID Setoran', 'Tanggal', 'Nasabah', 'Berat', 'Estimasi', 'Status'],
            'rows' => [['ST-240601', '12 Jun 2025', 'Alya Rahma', '2,50 kg', 'Rp 2.500', 'Menunggu'], ['ST-240600', '12 Jun 2025', 'M. Iqbal', '5,20 kg', 'Rp 8.750', 'Menunggu'], ['ST-240598', '10 Jun 2025', 'Siti Aminah', '1,80 kg', 'Rp 4.500', 'Terkunci']],
        ],
        'portal/petugas_piket/harga-acuan' => [
            'title' => 'Sandi dan Harga', 'role' => 'Petugas Piket',
            'description' => 'Daftar jenis, kategori, kode, dan harga sampah. Hanya Admin yang dapat mengubah data.',
            'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga'],
            'rows' => [['Kardus', 'Kertas', 'A01', 'Rp 1.000/kg'], ['Kertas HVS', 'Kertas', 'A04', 'Rp 1.500/kg'], ['Botol PET', 'Plastik', 'B03', 'Rp 2.500/kg'], ['Kaleng Aluminium', 'Logam', 'C02', 'Rp 8.000/kg']],
        ],
        'portal/bendahara/pendaftaran' => [
            'title' => 'Pendaftaran Nasabah', 'role' => 'Bendahara',
            'description' => 'Periksa pendaftar baru dan aktifkan akun yang telah memenuhi persyaratan.',
            'headers' => ['Tanggal', 'Nama', 'Kategori', 'Pembayaran', 'Status'],
            'rows' => [['12 Jun 2025', 'Rizka Amalia', 'Mahasiswa', 'Transfer', 'Menunggu'], ['11 Jun 2025', 'Bagus Pratama', 'Mahasiswa', 'Tunai', 'Menunggu'], ['10 Jun 2025', 'Dr. Nur Azizah', 'Dosen', 'Transfer', 'Aktif']],
        ],
        'portal/bendahara/harga-acuan' => [
            'title' => 'Sandi dan Harga', 'role' => 'Bendahara',
            'description' => 'Daftar jenis, kategori, kode, dan harga sampah. Hanya Admin yang dapat mengubah data.',
            'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga'],
            'rows' => [['Kardus', 'Kertas', 'A01', 'Rp 1.000/kg'], ['Kertas HVS', 'Kertas', 'A04', 'Rp 1.500/kg'], ['Botol PET', 'Plastik', 'B03', 'Rp 2.500/kg'], ['Kaleng Aluminium', 'Logam', 'C02', 'Rp 8.000/kg']],
        ],
        'portal/bendahara/pencairan' => [
            'title' => 'Pengajuan Pencairan', 'role' => 'Bendahara',
            'description' => 'Verifikasi saldo dan selesaikan pembayaran kepada nasabah.',
            'headers' => ['No. Pengajuan', 'Nasabah', 'Nominal', 'Metode', 'Tanggal', 'Status'],
            'rows' => [['PC-0051', 'Alya Rahma', 'Rp 50.000', 'Transfer', '12 Jun 2025', 'Diajukan'], ['PC-0050', 'M. Iqbal', 'Rp 75.000', 'Tunai', '11 Jun 2025', 'Diverifikasi'], ['PC-0049', 'Siti Aminah', 'Rp 40.000', 'Transfer', '10 Jun 2025', 'Dibayar']],
        ],
        'portal/bendahara/buku-tabungan' => [
            'title' => 'Buku Tabungan Nasabah', 'role' => 'Bendahara',
            'description' => 'Cari dan pantau buku tabungan seluruh nasabah dalam mode baca.',
            'headers' => ['No. Rekening', 'Nasabah', 'Kategori', 'Saldo Fix', 'Tersedia', 'Status'],
            'rows' => [['BSS-2025-0182', 'Alya Rahma', 'Mahasiswa', 'Rp 125.000', 'Rp 100.000', 'Aktif'], ['BSS-2024-0141', 'M. Iqbal', 'Mahasiswa', 'Rp 210.500', 'Rp 135.500', 'Aktif'], ['BSS-2023-0098', 'Siti Aminah', 'Tendik', 'Rp 88.000', 'Rp 88.000', 'Aktif']],
        ],
        'portal/bendahara/kas' => [
            'title' => 'Kas BSS', 'role' => 'Bendahara',
            'description' => 'Catat, ubah, dan hapus transaksi pemasukan dan pengeluaran Kas BSS.',
            'headers' => ['Tanggal', 'Referensi', 'Keterangan', 'Masuk', 'Keluar', 'Status'],
            'rows' => [['12 Jun 2025', 'PG-0625-01', 'Penjualan periode', 'Rp 1.850.000', '—', 'Tercatat'], ['12 Jun 2025', 'PC-0049', 'Pencairan Siti Aminah', '—', 'Rp 40.000', 'Dibayar'], ['10 Jun 2025', 'REG-0182', 'Biaya pendaftaran', 'Rp 10.000', '—', 'Tercatat']],
        ],
        'portal/bendahara/laporan' => [
            'title' => 'Rekap & Laporan', 'role' => 'Bendahara',
            'description' => 'Rekap dan laporan keuangan BSS berdasarkan periode yang dipilih.',
            'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga'],
            'rows' => [['Kardus', 'Kertas', 'A01', 'Rp 1.000/kg'], ['Kertas HVS', 'Kertas', 'A04', 'Rp 1.500/kg'], ['Botol PET', 'Plastik', 'B03', 'Rp 2.500/kg'], ['Kaleng Aluminium', 'Logam', 'C02', 'Rp 8.000/kg']],
        ],
        'portal/admin/harga-acuan' => [
            'title' => 'Sandi dan Harga', 'role' => 'Admin',
            'description' => 'Kelola jenis, kategori, kode, dan harga sampah. Hanya Admin yang dapat mengubah data.',
            'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga'],
            'rows' => [['Kardus', 'Kertas', 'A01', 'Rp 1.000/kg'], ['Kertas HVS', 'Kertas', 'A04', 'Rp 1.500/kg'], ['Botol PET', 'Plastik', 'B03', 'Rp 2.500/kg'], ['Kaleng Aluminium', 'Logam', 'C02', 'Rp 8.000/kg']],
        ],
        'portal/admin/pengguna' => [
            'title' => 'Pengguna & Peran', 'role' => 'Admin',
            'description' => 'Kelola akun anggota BSS dan buat atau hapus akun nasabah langsung dari sistem.',
            'headers' => ['ID', 'Nama', 'Peran', 'Status', 'Aktivitas Terakhir'],
            'rows' => [['USR-0182', 'Alya Rahma', 'Nasabah', 'Aktif', '12 Jun 2025'], ['USR-0041', 'Fikri Ramadhan', 'Petugas', 'Aktif', '11 Jun 2025'], ['USR-0008', 'Nabila Putri', 'Bendahara', 'Aktif', '10 Jun 2025'], ['USR-0003', 'Dr. Ahmad Fauzan', 'Ketua', 'Aktif', '09 Jun 2025']],
        ],
        'portal/admin/buku-tabungan' => [
            'title' => 'Buku Tabungan Nasabah', 'role' => 'Admin',
            'description' => 'Kelola buku tabungan nasabah untuk memperbaiki kesalahan input petugas atau kesalahan data lainnya.',
            'headers' => ['No. Rekening', 'Nasabah', 'Kategori', 'Saldo Fix', 'Tersedia', 'Status'],
            'rows' => [['BSS-2025-0182', 'Alya Rahma', 'Mahasiswa', 'Rp 125.000', 'Rp 100.000', 'Aktif'], ['BSS-2024-0141', 'M. Iqbal', 'Mahasiswa', 'Rp 210.500', 'Rp 135.500', 'Aktif'], ['BSS-2023-0098', 'Siti Aminah', 'Tendik', 'Rp 88.000', 'Rp 88.000', 'Aktif']],
        ],
        'portal/admin/audit' => [
            'title' => 'Log Aktivitas / Audit', 'role' => 'Admin',
            'description' => 'Jejak perubahan penting beserta pengguna, waktu, dan alasannya.',
            'headers' => ['Waktu', 'Pengguna', 'Peran', 'Aktivitas', 'Objek', 'Status'],
            'rows' => [['12 Jun, 10:42', 'Dimas Akbar', 'Admin', 'Ubah harga acuan', 'A01', 'Berhasil'], ['12 Jun, 09:18', 'Fikri Ramadhan', 'Petugas', 'Buat setoran', 'ST-240601', 'Berhasil'], ['11 Jun, 15:30', 'Dimas Akbar', 'Admin', 'Aktifkan pengguna', 'USR-0182', 'Berhasil']],
        ],
        'portal/ketua/pengesahan' => [
            'title' => 'Pengesahan Periode', 'role' => 'Ketua',
            'description' => 'Tinjau nota, alokasi, tarif operasional, dan rekonsiliasi sebelum Final.',
            'headers' => ['Periode', 'Cut-off', 'Total Nota', 'Selisih', 'Tarif/kg', 'Status'],
            'rows' => [['Juni I 2025', '10 Jun 2025', 'Rp 1.850.000', '0,80 kg', 'Rp 250', 'Menunggu persetujuan'], ['Mei II 2025', '25 Mei 2025', 'Rp 1.420.000', '0,35 kg', 'Rp 250', 'Final'], ['Mei I 2025', '10 Mei 2025', 'Rp 1.280.000', '0,20 kg', 'Rp 225', 'Final']],
        ],
        'portal/ketua/buku-tabungan' => [
            'title' => 'Buku Tabungan Nasabah', 'role' => 'Ketua',
            'description' => 'Pantau saldo dan transaksi nasabah dalam mode baca.',
            'headers' => ['No. Rekening', 'Nasabah', 'Setoran', 'Saldo Fix', 'Tersedia', 'Status'],
            'rows' => [['BSS-2025-0182', 'Alya Rahma', '12', 'Rp 125.000', 'Rp 100.000', 'Aktif'], ['BSS-2024-0141', 'M. Iqbal', '21', 'Rp 210.500', 'Rp 135.500', 'Aktif'], ['BSS-2023-0098', 'Siti Aminah', '18', 'Rp 88.000', 'Rp 88.000', 'Aktif']],
        ],
        'portal/ketua/harga-acuan' => [
            'title' => 'Sandi dan Harga', 'role' => 'Ketua',
            'description' => 'Daftar jenis, kategori, kode, dan harga sampah. Hanya Admin yang dapat mengubah data.',
            'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga'],
            'rows' => [['Kardus', 'Kertas', 'A01', 'Rp 1.000/kg'], ['Kertas HVS', 'Kertas', 'A04', 'Rp 1.500/kg'], ['Botol PET', 'Plastik', 'B03', 'Rp 2.500/kg'], ['Kaleng Aluminium', 'Logam', 'C02', 'Rp 8.000/kg']],
        ],
        'portal/ketua/buku-kas' => [
            'title' => 'Buku Kas BSS', 'role' => 'Ketua',
            'description' => 'Pantau pemasukan, pengeluaran, kas sosial, dan posisi kas.',
            'headers' => ['Tanggal', 'Referensi', 'Keterangan', 'Debit', 'Kredit', 'Saldo'],
            'rows' => [['12 Jun 2025', 'PG-0625-01', 'Penjualan periode', 'Rp 1.850.000', '—', 'Rp 3.425.000'], ['12 Jun 2025', 'PC-0049', 'Pencairan nasabah', '—', 'Rp 40.000', 'Rp 3.385.000'], ['10 Jun 2025', 'OP-0018', 'Operasional', 'Rp 51.000', '—', 'Rp 3.425.000']],
        ],
        'portal/ketua/laporan' => [
            'title' => 'Rekap & Laporan', 'role' => 'Ketua',
            'description' => 'Rekap dan laporan keuangan BSS berdasarkan periode yang dipilih.',
            'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga'],
            'rows' => [['Kardus', 'Kertas', 'A01', 'Rp 1.000/kg'], ['Kertas HVS', 'Kertas', 'A04', 'Rp 1.500/kg'], ['Botol PET', 'Plastik', 'B03', 'Rp 2.500/kg'], ['Kaleng Aluminium', 'Logam', 'C02', 'Rp 8.000/kg']],
        ],
        'portal/ketua/audit' => [
            'title' => 'Audit Log', 'role' => 'Ketua',
            'description' => 'Pantau jejak aktivitas kritikal dalam mode hanya baca.',
            'headers' => ['Waktu', 'Pengguna', 'Peran', 'Aktivitas', 'Objek', 'Status'],
            'rows' => [['12 Jun, 10:42', 'Dimas Akbar', 'Admin', 'Ubah harga acuan', 'A01', 'Berhasil'], ['12 Jun, 09:18', 'Fikri Ramadhan', 'Petugas', 'Buat setoran', 'ST-240601', 'Berhasil']],
        ],
    ];

    $isPortal = str_starts_with($path, 'portal/');
    $role = $roles[$roleKey] ?? $roles['nasabah'];
    $dashboard = $dashboardData[$roleKey] ?? $dashboardData['nasabah'];
    $tablePage = $tablePages[$path] ?? null;
    $screenTitles = [
        'daftar' => 'Pendaftaran Nasabah',
        'cara-daftar' => 'Cara Pendaftaran',
        'profil' => 'Profil BSS',
        'harga-acuan' => 'Harga Acuan',
        'masuk' => 'Masuk ke portal BSS',
        'portal/nasabah/pencairan' => 'Pencairan Saldo',
        'portal/nasabah/profil' => 'Profil Saya',
        'portal/petugas_piket/input-setoran' => 'Input Setoran',
        'portal/bendahara/periode' => 'Periode Pengepulan',
        'portal/bendahara/impor' => 'Impor Data Historis',
        'portal/admin/impor' => 'Impor Data Keanggotaan',
    ];
    $pageTitle = $tablePage['title'] ?? $screenTitles[$path] ?? $dashboard['title'];
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7f4">
    <title>BSS UINSA — {{ $pageTitle }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f5f7f4] font-sans text-[#183b31] antialiased">
@if (!$isPortal)
    <header class="border-b border-[#e5eae4] bg-white">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8" aria-label="Navigasi utama">
            <a href="/" class="flex items-center gap-3 font-bold text-[#174a3a]">
                <span class="flex size-10 items-center justify-center rounded-xl bg-[#087a59] text-lg text-white">♻</span>
                BSS UINSA
            </a>
            <div class="hidden items-center gap-6 text-sm font-medium text-[#52645c] md:flex">
                <a href="/profil" class="hover:text-[#087a59]">Tentang BSS</a>
                <a href="/cara-daftar" class="hover:text-[#087a59]">Cara Daftar</a>
                <a href="/harga-acuan" class="hover:text-[#087a59]">Harga Acuan</a>
            </div>
            <a href="/masuk" class="rounded-full bg-[#087a59] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#066849]">Masuk</a>
        </nav>
    </header>

    <main class="mx-auto max-w-6xl px-5 py-12 sm:px-8 sm:py-16">
        @if ($path === 'daftar')
            <div class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
                <section class="h-fit rounded-3xl bg-[#0b684e] p-7 text-white sm:p-9">
                    <a href="/" class="text-sm font-medium text-white/75 hover:text-white">← Kembali ke beranda</a>
                    <p class="mt-10 text-sm font-semibold uppercase tracking-widest text-[#b8e3c9]">Pendaftaran Nasabah</p>
                    <h1 class="mt-3 text-3xl font-semibold sm:text-4xl">Mulai tabungan sampah Anda.</h1>
                    <p class="mt-4 leading-7 text-white/75">Lengkapi informasi awal. Pendaftaran akan diverifikasi oleh Bendahara BSS.</p>
                    <div class="mt-8 rounded-2xl bg-white/10 p-5">
                        <span class="text-sm text-white/70">Biaya pendaftaran</span>
                        <strong class="mt-1 block text-3xl">Rp 10.000</strong>
                        <span class="mt-1 block text-sm text-white/70">Dibayarkan sesuai metode yang dipilih.</span>
                    </div>
                </section>
                <form method="POST" action="{{ url('/daftar') }}" enctype="multipart/form-data" class="space-y-5 rounded-3xl border border-[#e3e9e2] bg-white p-6 shadow-sm sm:p-8">
                    @csrf
                    @if (session('success'))
                        <div class="rounded-xl border border-[#b7dec2] bg-[#edf7ef] px-4 py-3 text-sm font-medium text-[#1b5e3b]">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="rounded-xl border border-[#f2c6c2] bg-[#fdf1f0] px-4 py-3 text-sm font-medium text-[#9a3b33]">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="rounded-xl border border-[#f2c6c2] bg-[#fdf1f0] px-4 py-3 text-sm text-[#9a3b33]">
                            @foreach ($errors->all() as $err)<p>{{ $err }}</p>@endforeach
                        </div>
                    @endif
                    @foreach ([['1', 'Data diri', 'Informasi dasar calon nasabah.'], ['2', 'Kata sandi', 'Siapkan akses akun dengan minimal 8 karakter.'], ['3', 'Metode & bukti bayar', 'Pilih Tunai di loket atau Transfer dengan bukti pembayaran Rp10.000.']] as $step)
                        <div class="flex gap-3 border-b border-[#edf0eb] pb-4">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#e7f2e9] text-sm font-bold text-[#087a59]">{{ $step[0] }}</span>
                            <div><h2 class="font-semibold">{{ $step[1] }}</h2><p class="mt-1 text-sm text-[#738078]">{{ $step[2] }}</p></div>
                        </div>
                        @if ($step[0] === '1')
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="text-sm font-medium">Nama lengkap<input name="nama_lengkap" value="{{ old('nama_lengkap') }}" required maxlength="120" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal outline-none focus:border-[#087a59]" placeholder="Masukkan nama lengkap"></label>
                                <label class="text-sm font-medium">Kategori<select name="kategori" required class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-white px-4 py-3 font-normal"><option value="">Pilih kategori</option>@foreach (['Mahasiswa', 'Dosen', 'Tenaga Kependidikan', 'Tendik'] as $kat)<option value="{{ $kat }}" @selected(old('kategori') === $kat)>{{ $kat }}</option>@endforeach</select></label>
                                <label class="text-sm font-medium">Email<input name="email" type="email" value="{{ old('email') }}" required maxlength="120" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="nama@email.com"></label>
                                <label class="text-sm font-medium">Nomor kontak<input name="no_hp" value="{{ old('no_hp') }}" required maxlength="25" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="08xxxxxxxxxx"></label>
                                <label class="text-sm font-medium">NIM / NIP / No. Identitas<input name="nim_nip_identitas" value="{{ old('nim_nip_identitas') }}" maxlength="40" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="Opsional"></label>
                                <label class="text-sm font-medium">Alamat<input name="alamat" value="{{ old('alamat') }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="Alamat domisili"></label>
                            </div>
                        @elseif ($step[0] === '2')
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="text-sm font-medium">Kata sandi<input name="password" type="password" required minlength="8" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="Minimal 8 karakter"></label>
                                <label class="text-sm font-medium">Konfirmasi kata sandi<input name="password_confirmation" type="password" required minlength="8" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="Ulangi kata sandi"></label>
                            </div>
                        @else
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="block text-sm font-medium">Metode pembayaran<select name="metode_pembayaran" required class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-white px-4 py-3 font-normal"><option value="">Pilih metode</option><option value="Tunai di loket" @selected(old('metode_pembayaran') === 'Tunai di loket')>Tunai di loket</option><option value="Transfer" @selected(old('metode_pembayaran') === 'Transfer')>Transfer</option></select></label>
                                <label class="block text-sm font-medium">Bukti pembayaran (JPG/PNG/PDF, maks 5MB)<input name="bukti_pembayaran" type="file" required accept=".jpg,.jpeg,.png,.pdf" class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5 text-xs font-normal"></label>
                            </div>
                            <label class="flex items-start gap-3 text-sm leading-6 text-[#58675f]"><input type="checkbox" required class="mt-1 accent-[#087a59]">Saya menyatakan data yang diisi benar dan siap mengikuti proses verifikasi. (Jika sebelumnya ditolak, gunakan email yang sama untuk registrasi ulang).</label>
                        @endif
                    @endforeach
                    <button type="submit" class="w-full rounded-xl bg-[#087a59] px-5 py-3.5 font-semibold text-white hover:bg-[#066849]">Kirim Pendaftaran</button>
                </form>
            </div>
        @elseif ($path === 'cara-daftar')
            <section class="mx-auto max-w-3xl text-center">
                <p class="text-sm font-bold uppercase tracking-widest text-[#168262]">Cara Pendaftaran</p>
                <h1 class="mt-3 text-4xl font-semibold tracking-tight sm:text-5xl">Menjadi nasabah dalam beberapa langkah.</h1>
                <p class="mt-5 leading-7 text-[#6b7971]">Siapkan data diri, pilih kategori nasabah, dan selesaikan biaya pendaftaran sebelum verifikasi.</p>
            </section>
            <div class="mt-10 grid gap-4 sm:grid-cols-2">
                @foreach ([['01', 'Isi formulir', 'Lengkapi identitas, kontak, kategori, dan informasi akun.'], ['02', 'Selesaikan biaya', 'Biaya pendaftaran Rp10.000 melalui metode yang tersedia.'], ['03', 'Tunggu verifikasi', 'Bendahara memeriksa data dan bukti pembayaran.'], ['04', 'Akun aktif', 'Nomor rekening diterbitkan dan portal nasabah dapat digunakan.']] as $step)
                    <article class="rounded-3xl border border-[#e3e9e2] bg-white p-6 sm:p-8">
                        <span class="text-sm font-bold tracking-widest text-[#e99a38]">{{ $step[0] }}</span>
                        <h2 class="mt-4 text-xl font-semibold">{{ $step[1] }}</h2>
                        <p class="mt-2 leading-7 text-[#738078]">{{ $step[2] }}</p>
                    </article>
                @endforeach
            </div>
            <div class="mt-8 text-center"><a href="/daftar" class="inline-flex rounded-full bg-[#087a59] px-6 py-3.5 font-semibold text-white">Mulai Pendaftaran →</a></div>
        @elseif ($path === 'profil')
            <section class="mx-auto max-w-3xl text-center">
                <p class="text-sm font-bold uppercase tracking-widest text-[#168262]">Profil BSS</p>
                <h1 class="mt-3 text-4xl font-semibold sm:text-5xl">Mengelola sampah dengan nilai amanah.</h1>
                <p class="mt-5 leading-7 text-[#6b7971]">Bank Sampah Syariah UINSA hadir sebagai ruang belajar dan layanan pengelolaan sampah terpilah di lingkungan kampus.</p>
            </section>
            <section class="mt-12 grid items-center gap-8 rounded-3xl border border-[#e3e9e2] bg-white p-6 sm:p-9 lg:grid-cols-2">
                <img class="h-72 w-full rounded-2xl object-cover" src="https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?auto=format&fit=crop&w=1000&q=85" alt="Kegiatan pemilahan sampah BSS" loading="lazy">
                <div>
                    <h2 class="text-2xl font-semibold">Tertib, transparan, dan bermanfaat</h2>
                    <p class="mt-4 leading-7 text-[#6b7971]">BSS membantu pencatatan setoran, proses pengepulan, dan pengelolaan tabungan sampah secara terpusat. Nasabah dapat mengikuti status transaksi melalui portal pribadi.</p>
                    <ul class="mt-6 space-y-3 text-sm font-medium text-[#37614e]">
                        <li>✓ Edukasi pemilahan</li><li>✓ Pencatatan digital</li><li>✓ Pengelolaan amanah</li>
                    </ul>
                </div>
            </section>
        @elseif ($path === 'harga-acuan')
            @php
                $livePublicPrices = \App\Models\SandiSampah::where('is_active', true)->orderBy('kode')->get();
            @endphp
            <section class="mb-8">
                <p class="text-sm font-bold uppercase tracking-widest text-[#168262]">Harga Acuan</p>
                <h1 class="mt-3 text-4xl font-semibold">Referensi estimasi nilai sampah.</h1>
                <p class="mt-3 max-w-3xl leading-7 text-[#6b7971]">Harga acuan membantu memberikan estimasi awal. Nilai akhir ditetapkan setelah periode pengepulan disahkan.</p>
            </section>
            <div class="overflow-hidden rounded-3xl border border-[#e3e9e2] bg-white">
                <p class="border-b border-amber-100 bg-amber-50 px-5 py-4 text-sm text-amber-900">Estimasi, tidak mengikat. Nilai akhir ditetapkan setelah periode pengepulan disahkan oleh Ketua BSS.</p>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[650px] text-left text-sm">
                        <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#718078]"><tr>@foreach (['Sandi', 'Jenis Sampah', 'Kategori', 'Harga Acuan/kg', 'Diperbarui'] as $header)<th class="px-5 py-4 font-semibold">{{ $header }}</th>@endforeach</tr></thead>
                        <tbody class="divide-y divide-[#edf0eb]">
                            @forelse ($livePublicPrices as $sp)
                                <tr class="text-[#40554b]">
                                    <td class="px-5 py-4 font-semibold">{{ $sp->kode }}</td>
                                    <td class="px-5 py-4">{{ $sp->jenis }}</td>
                                    <td class="px-5 py-4">{{ $sp->kategori }}</td>
                                    <td class="px-5 py-4">Rp {{ number_format((float) $sp->harga_acuan, 0, ',', '.') }}/kg</td>
                                    <td class="px-5 py-4">{{ $sp->updated_at?->format('d M Y') ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-6 text-center text-[#738078]">Belum ada data sandi sampah.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @elseif ($path === 'masuk')
            <section class="mx-auto max-w-lg rounded-3xl border border-[#e3e9e2] bg-white p-7 shadow-sm sm:p-9">
                <a href="/" class="text-sm font-medium text-[#087a59]">← Kembali ke beranda</a>
                <div class="mt-7 text-center">
                    <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-[#087a59] text-2xl text-white">♻</span>
                    <p id="portal-role-label" class="mt-5 text-sm font-semibold text-[#168262]">Portal pengguna</p>
                    <h1 class="mt-2 text-3xl font-semibold">Masuk ke portal BSS</h1>
                    <p class="mt-3 text-sm leading-6 text-[#738078]">Peran dan dashboard ditentukan otomatis dari akun yang terdaftar, bukan dipilih pengguna.</p>
                </div>
                <form method="POST" action="{{ url('/masuk') }}" class="mt-7 space-y-4">
                    @csrf
                    @if ($errors->any())
                        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700">
                            {{ $errors->first() }}
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700">
                            {{ session('error') }}
                        </div>
                    @endif
                    @if (session('success'))
                        <div class="rounded-xl border border-[#b7dec2] bg-[#edf7ef] px-4 py-3 text-xs font-medium text-[#1b5e3b]">
                            {{ session('success') }}
                        </div>
                    @endif
                    <label class="block text-sm font-medium">Email atau username<input id="login-email" name="email" type="email" required class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" value="{{ old('email', 'nasabah@bss.uinsa.ac.id') }}"></label>
                    <label class="block text-sm font-medium">Kata sandi<input name="password" type="password" required class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" value="demobss"></label>
                    <button type="submit" class="w-full rounded-xl bg-[#087a59] px-5 py-3.5 font-semibold text-white">Masuk ke Portal →</button>
                    <button type="button" onclick="document.getElementById('modal-lupa-sandi').classList.remove('hidden'); document.getElementById('modal-lupa-sandi').classList.add('flex');" class="w-full text-center text-sm font-medium text-[#087a59] hover:underline">Lupa kata sandi?</button>
                </form>
                <div id="modal-lupa-sandi" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
                    <div class="w-full max-w-md space-y-5 rounded-2xl bg-white p-6 shadow-xl">
                        <div class="flex items-center justify-between border-b border-[#edf0eb] pb-3">
                            <div>
                                <p class="text-xs font-semibold text-[#168262]">Reset Kata Sandi Mandiri</p>
                                <h3 class="text-lg font-semibold">Lupa Kata Sandi (OTP Email)</h3>
                            </div>
                            <button type="button" onclick="document.getElementById('modal-lupa-sandi').classList.add('hidden')" class="rounded-lg p-1 text-sm text-[#738078] hover:bg-[#f4f7f3]">✕</button>
                        </div>
                        <form method="POST" action="{{ url('/lupa-sandi/otp') }}" class="space-y-3 border-b border-[#edf0eb] pb-4">
                            @csrf
                            <p class="text-xs text-[#738078]">Langkah 1: Minta kode OTP 6 digit ke email terdaftar Anda.</p>
                            <div class="flex gap-2">
                                <input type="email" name="email" required placeholder="Email terdaftar..." value="{{ old('email') }}" class="flex-1 rounded-xl border border-[#dce4dc] px-3 py-2 text-sm">
                                <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-xs font-semibold text-white hover:bg-[#066849]">Kirim OTP</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ url('/lupa-sandi/reset') }}" class="space-y-3">
                            @csrf
                            <p class="text-xs text-[#738078]">Langkah 2: Masukkan kode OTP dan kata sandi baru.</p>
                            <label class="block text-xs font-medium">Email<input type="email" name="email" required value="{{ old('email') }}" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                            <label class="block text-xs font-medium">Kode OTP (6 digit)<input type="text" name="otp" required maxlength="6" minlength="6" placeholder="123456" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm tracking-widest"></label>
                            <label class="block text-xs font-medium">Kata Sandi Baru<input type="password" name="password" required minlength="8" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                            <label class="block text-xs font-medium">Konfirmasi Kata Sandi Baru<input type="password" name="password_confirmation" required minlength="8" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                            <button type="submit" class="w-full rounded-xl bg-[#087a59] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#066849]">Simpan Kata Sandi Baru</button>
                        </form>
                    </div>
                </div>
                <div class="mt-7 border-t border-[#edf0eb] pt-5">
                    <p class="text-center text-xs font-semibold uppercase tracking-widest text-[#859189]">Pratinjau desain portal</p>
                    <div class="mt-3 flex flex-wrap justify-center gap-2">@foreach (['Nasabah' => 'nasabah', 'Petugas Piket' => 'petugas', 'Bendahara' => 'bendahara', 'Admin' => 'admin', 'Ketua' => 'ketua'] as $label => $previewRole)<button type="button" data-role-btn data-role-label="Portal {{ $label }}" data-role-email="{{ $previewRole }}@bss.uinsa.ac.id" class="rounded-full border border-[#dce4dc] px-3 py-2 text-xs font-semibold text-[#37614e] hover:bg-[#f1f5ef]">{{ $label }}</button>@endforeach</div>
                    <script>
                        (function () {
                            const labelEl = document.getElementById('portal-role-label');
                            const emailEl = document.getElementById('login-email');
                            const buttons = document.querySelectorAll('[data-role-btn]');
                            if (!labelEl || !buttons.length) return;
                            buttons.forEach(function (btn) {
                                btn.addEventListener('click', function () {
                                    labelEl.textContent = btn.getAttribute('data-role-label') || 'Portal pengguna';
                                    if (emailEl && btn.getAttribute('data-role-email')) {
                                        emailEl.value = btn.getAttribute('data-role-email');
                                    }
                                    buttons.forEach(function (b) {
                                        b.classList.remove('bg-[#087a59]', 'text-white', 'border-[#087a59]');
                                        b.classList.add('border-[#dce4dc]', 'text-[#37614e]');
                                    });
                                    btn.classList.remove('border-[#dce4dc]', 'text-[#37614e]');
                                    btn.classList.add('bg-[#087a59]', 'text-white', 'border-[#087a59]');
                                });
                            });
                        })();
                    </script>
                    <p class="mt-4 text-center text-xs leading-5 text-[#87938c]">Tautan pratinjau hanya untuk demonstrasi desain dan bukan pemilihan peran saat login.</p>
                </div>
            </section>
        @else
            <section class="rounded-3xl border border-[#e3e9e2] bg-white p-8 text-center">
                <h1 class="text-2xl font-semibold">Halaman tidak ditemukan</h1>
                <a class="mt-4 inline-block text-sm font-semibold text-[#087a59]" href="/">Kembali ke beranda</a>
            </section>
        @endif
    </main>
    <footer class="border-t border-[#e4e9e3] bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-6 text-xs text-[#87938c] sm:flex-row sm:justify-between sm:px-8">
            <span>© {{ date('Y') }} BSS UINSA</span><span>Dikelola dengan amanah untuk lingkungan · UIN Sunan Ampel Surabaya</span>
        </div>
    </footer>
@else
    <div class="min-h-screen lg:flex">
        <aside class="flex w-full shrink-0 flex-col border-b border-[#e1e8e1] bg-white lg:fixed lg:inset-y-0 lg:w-72 lg:border-b-0 lg:border-r">
            <div class="flex items-center justify-between px-5 py-5 lg:px-6">
                <a href="/" class="flex items-center gap-3 font-bold text-[#174a3a]">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-[#087a59] text-lg text-white">♻</span>BSS UINSA
                </a>
                <details class="relative lg:hidden">
                    <summary class="cursor-pointer list-none rounded-lg border border-[#dce4dc] px-3 py-2 text-sm font-semibold text-[#37614e]">Menu</summary>
                    <nav class="absolute right-0 top-12 z-30 flex w-64 flex-col rounded-xl border border-[#e3e9e2] bg-white p-2 shadow-xl">
                        @foreach ($role['menu'] as $item)<a class="rounded-lg px-3 py-2.5 text-sm hover:bg-[#f1f5ef]" href="{{ $item[1] }}">{{ $item[0] }}</a>@endforeach
                        <form method="POST" action="{{ url('/keluar') }}" class="inline">@csrf<button type="submit" class="rounded-lg px-3 py-2.5 text-sm text-[#9a483e] hover:bg-red-50 w-full text-left">Keluar dari portal</button></form>
                    </nav>
                </details>
            </div>
            <div class="hidden items-center gap-3 border-y border-[#edf0eb] px-6 py-4 lg:flex">
                <span class="flex size-10 items-center justify-center rounded-full bg-[#e8f1e8] text-sm font-bold text-[#087a59]">{{ $role['initials'] }}</span>
                <span><strong class="block text-sm">{{ $role['name'] }}</strong><span class="text-xs text-[#758279]">{{ $role['label'] }}</span></span>
            </div>
            <nav class="hidden flex-1 overflow-y-auto px-4 py-5 lg:block" aria-label="Menu portal">
                <p class="px-3 pb-3 text-xs font-bold uppercase tracking-widest text-[#9aa49d]">Menu Utama</p>
                <div class="space-y-1">
                    @foreach ($role['menu'] as $item)
                        <a class="{{ $path === ltrim($item[1], '/') ? 'bg-[#eaf4ed] font-semibold text-[#087a59]' : 'text-[#53645b] hover:bg-[#f4f7f3]' }} flex rounded-xl px-3 py-2.5 text-sm transition" href="{{ $item[1] }}">{{ $item[0] }}</a>
                    @endforeach
                </div>
            </nav>
            <div class="hidden border-t border-[#edf0eb] p-5 lg:block">
                <div class="rounded-2xl bg-[#f2f7f1] p-4">
                    <strong class="text-sm">Butuh bantuan?</strong>
                    <p class="mt-1 text-xs leading-5 text-[#748078]">Lihat panduan penggunaan portal BSS.</p>
                    <button type="button" class="mt-3 text-xs font-semibold text-[#087a59]">Buka panduan →</button>
                </div>
                <form method="POST" action="{{ url('/keluar') }}" class="mt-4">@csrf<button type="submit" class="block px-2 py-2 text-sm font-medium text-[#9a483e] w-full text-left">Keluar dari portal</button></form>
            </div>
        </aside>

        <div class="min-w-0 flex-1 lg:ml-72">
            <header class="flex items-center justify-between border-b border-[#e5eae4] bg-white px-5 py-4 sm:px-8">
                <div class="text-sm text-[#758279]"><a class="hover:text-[#087a59]" href="/portal/{{ $roleKey }}/dashboard">{{ $role['label'] }}</a><span class="px-2">/</span>{{ $pageTitle }}</div>
                <button type="button" class="flex size-10 items-center justify-center rounded-full bg-[#e8f1e8] text-sm font-bold text-[#087a59]" aria-label="Profil akun">{{ $role['initials'] }}</button>
            </header>

            <main class="mx-auto max-w-7xl space-y-6 px-5 py-7 sm:px-8 sm:py-9">
                @if (str_ends_with($path, '/dashboard'))
                    @php $dl = $dashboardLive ?? $dashboard; @endphp
                    <section>
                        <p class="text-sm font-semibold text-[#168262]">{{ $role['label'] }}</p>
                        <h1 class="mt-1 text-3xl font-semibold tracking-tight sm:text-4xl">{{ $dl['title'] }}</h1>
                        <p class="mt-2 text-sm text-[#738078]">{{ $dl['description'] }}</p>
                    </section>
                    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach ($dl['metrics'] as $index => $metric)
                            <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
                                <div class="flex items-center justify-between"><span class="text-sm text-[#718078]">{{ $metric[0] }}</span><span class="flex size-9 items-center justify-center rounded-xl {{ $index % 2 ? 'bg-[#fff1d9] text-[#c07a20]' : 'bg-[#e7f2e9] text-[#087a59]' }}">↗</span></div>
                                <strong class="mt-4 block text-2xl tracking-tight">{{ $metric[1] }}</strong>
                                <span class="mt-1 block text-xs text-[#89948d]">{{ $metric[2] }}</span>
                            </article>
                        @endforeach
                    </section>
                    <section class="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
                        <div class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
                            <div class="flex items-start justify-between gap-4">
                                <div><h2 class="text-lg font-semibold">Perlu Ditindaklanjuti</h2><p class="mt-1 text-sm text-[#738078]">Informasi terbaru sesuai kewenangan Anda.</p></div>
                                <a class="text-sm font-semibold text-[#087a59]" href="{{ $role['menu'][1][1] }}">Lihat semua →</a>
                            </div>
                            <div class="mt-5 divide-y divide-[#edf0eb]">
                                @foreach ($dl['activity'] as $activity)
                                    <a class="flex items-center justify-between gap-4 py-4 first:pt-0 last:pb-0 hover:bg-[#fafcf9] rounded-xl px-2 -mx-2 transition" href="{{ $activity[3] ?? $role['menu'][1][1] }}">
                                        <span><strong class="block text-sm">{{ $activity[0] }}</strong><span class="mt-1 block text-xs text-[#738078]">{{ $activity[1] }}</span></span>
                                        <span class="shrink-0 rounded-full bg-[#edf6ee] px-3 py-1 text-xs font-semibold text-[#28704f]">{{ $activity[2] }}</span>
                                    </a>
                                @endforeach
                                @if (empty($dl['activity']))
                                    <p class="py-4 text-center text-sm text-[#738078]">Tidak ada aktivitas terbaru.</p>
                                @endif
                            </div>
                        </div>
                        @php $pb = $dl['periodeBerjalan'] ?? null; @endphp
                        <aside class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
                            <div class="flex items-start justify-between"><div><h2 class="font-semibold">Akumulasi Berjalan</h2><p class="mt-1 text-sm text-[#738078]">Menuju cut-off 1.000 kg otomatis</p></div><span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">{{ $pb['status'] ?? 'Terbuka' }}</span></div>
                            <div class="mt-6 grid grid-cols-2 gap-4">
                                <div class="rounded-xl bg-[#f6f8f5] p-4"><span class="text-xs text-[#78857d]">Setoran masuk</span><strong class="mt-1 block text-sm">{{ $pb['jumlah_setoran'] ?? 0 }} transaksi</strong></div>
                                <div class="rounded-xl bg-[#f6f8f5] p-4"><span class="text-xs text-[#78857d]">Total berat</span><strong class="mt-1 block text-sm">{{ number_format((float) ($pb['total_berat_kg'] ?? 0), 2, ',', '.') }} kg</strong></div>
                            </div>
                            @if ($pb)
                                <div class="mt-4">
                                    <div class="h-2.5 w-full rounded-full bg-[#edf0eb]"><div class="h-2.5 rounded-full bg-[#087a59]" style="width: {{ $pb['persen'] }}%"></div></div>
                                    <p class="mt-2 text-xs text-[#87938c]">{{ $pb['persen'] }}% menuju 1.000 kg.</p>
                                </div>
                            @endif
                        </aside>
                    </section>
                                @elseif (str_ends_with($path, '/harga-acuan'))
                    @include('portal.harga-acuan')
                @elseif ($path === 'portal/nasabah/buku-tabungan')
                    @include('portal.nasabah-buku-tabungan')
                @elseif ($path === 'portal/nasabah/profil')
                    @include('portal.nasabah-profil')
                @elseif ($path === 'portal/petugas_piket/riwayat-setoran')
                    @include('portal.petugas-riwayat-setoran')
                @elseif ($path === 'portal/bendahara/pendaftaran')
                    @include('portal.bendahara-pendaftaran')
                @elseif (in_array($path, ['portal/bendahara/periode', 'portal/ketua/pengesahan']))
                    @include('portal.periode')
                @elseif (in_array($path, ['portal/bendahara/kas', 'portal/ketua/buku-kas']))
                    @include('portal.bendahara-kas')
                @elseif ($path === 'portal/admin/pengguna')
                    @include('portal.admin-pengguna')
                @elseif (in_array($path, ['portal/admin/audit', 'portal/ketua/audit']))
                    @include('portal.audit')
                @elseif (in_array($path, ['portal/bendahara/buku-tabungan', 'portal/ketua/buku-tabungan', 'portal/admin/buku-tabungan']))
                    @include('portal.dana-tabungan')
                @elseif (in_array($path, ['portal/bendahara/laporan', 'portal/ketua/laporan']))
                    @include('portal.laporan')
                @elseif ($path === 'portal/bendahara/pencairan')
                    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                        <div>
                            <p class="text-sm font-semibold text-[#168262]">Bendahara</p>
                            <h1 class="mt-1 text-3xl font-semibold tracking-tight">Pengajuan Pencairan</h1>
                            <p class="mt-2 max-w-3xl text-sm leading-6 text-[#738078]">Verifikasi pengajuan nasabah, terbitkan kode verifikasi, dan selesaikan serah terima pembayaran.</p>
                        </div>
                    </section>

                    @if (session('success'))
                        <div class="rounded-2xl border border-[#b7dec2] bg-[#edf7ef] px-4 py-3 text-sm font-medium text-[#1b5e3b]">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="rounded-2xl border border-[#f2c6c2] bg-[#fdf1f0] px-4 py-3 text-sm font-medium text-[#9a3b33]">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="rounded-2xl border border-[#f2c6c2] bg-[#fdf1f0] px-4 py-3 text-sm text-[#9a3b33]">
                            @foreach ($errors->all() as $err)<p>{{ $err }}</p>@endforeach
                        </div>
                    @endif

                    <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
                        <h2 class="text-base font-semibold">Serah Terima Pencairan (Cek Kode Verifikasi)</h2>
                        <p class="mt-1 text-xs text-[#738078]">Masukkan kode verifikasi yang ditunjukkan nasabah untuk melihat detail pengajuan yang berstatus Disetujui dan menyelesaikan serah terima.</p>
                        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center">
                            <input id="cek-kode-input" type="text" placeholder="Contoh: A1B2C3D4E5F6" class="w-full rounded-xl border border-[#dce4dc] px-4 py-2.5 text-sm uppercase tracking-wider sm:max-w-xs">
                            <button id="cek-kode-btn" type="button" class="rounded-xl bg-[#087a59] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#066849]">Cek Kode</button>
                        </div>
                        <div id="cek-kode-error" class="mt-3 hidden rounded-xl border border-[#f2c6c2] bg-[#fdf1f0] px-4 py-3 text-sm text-[#9a3b33]"></div>
                        <div id="cek-kode-result" class="mt-4 hidden rounded-xl border border-[#dce9dd] bg-[#f8fbf7] p-4">
                            <div class="grid gap-3 text-sm sm:grid-cols-4">
                                <div><span class="block text-xs text-[#738078]">No. Pengajuan</span><strong id="ck-no">-</strong></div>
                                <div><span class="block text-xs text-[#738078]">Nasabah</span><strong id="ck-nasabah">-</strong><span id="ck-rek" class="block text-xs text-[#738078]"></span></div>
                                <div><span class="block text-xs text-[#738078]">Nominal</span><strong id="ck-nominal">-</strong></div>
                                <div><span class="block text-xs text-[#738078]">Status</span><strong id="ck-status" class="text-[#087a59]">-</strong></div>
                            </div>
                            <form id="serah-terima-form" method="POST" action="" class="mt-4 flex items-center justify-end">
                                @csrf
                                <input id="serah-terima-kode" type="hidden" name="kode_verifikasi" value="">
                                <button type="submit" class="rounded-xl bg-[#087a59] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#066849]">Konfirmasi Serah Terima (Selesai)</button>
                            </form>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
                        <form method="GET" action="{{ url('/portal/bendahara/pencairan') }}" class="flex flex-col gap-3 border-b border-[#edf0eb] p-4 sm:flex-row sm:items-center sm:justify-between">
                            <label class="flex min-w-0 items-center gap-2 rounded-xl border border-[#dce4dc] px-3 py-2.5 sm:w-80">
                                <span class="text-[#87938c]">⌕</span>
                                <input name="q" value="{{ request('q') }}" class="min-w-0 flex-1 border-0 p-0 text-sm outline-none focus:ring-0" placeholder="Cari no. pengajuan atau nasabah...">
                            </label>
                            <div class="flex flex-wrap items-center gap-2">
                                <select name="status" class="rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5 text-sm">
                                    <option value="">Semua status</option>
                                    @foreach (['Diajukan', 'Disetujui', 'Ditolak', 'Selesai'] as $st)
                                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="rounded-xl border border-[#dce4dc] px-4 py-2.5 text-sm font-semibold text-[#37614e] hover:bg-[#f4f7f3]">Filter</button>
                            </div>
                        </form>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[780px] text-left text-sm">
                                <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                                    <tr>
                                        <th class="px-4 py-4 font-semibold">No. Pengajuan</th>
                                        <th class="px-4 py-4 font-semibold">Nasabah</th>
                                        <th class="px-4 py-4 font-semibold">Nominal</th>
                                        <th class="px-4 py-4 font-semibold">Metode</th>
                                        <th class="px-4 py-4 font-semibold">Tanggal</th>
                                        <th class="px-4 py-4 font-semibold">Status</th>
                                        <th class="px-4 py-4 font-semibold">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#edf0eb]">
                                    @forelse ($pencairanList ?? [] as $item)
                                        <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                                            <td class="whitespace-nowrap px-4 py-4 font-medium">{{ $item->no_pengajuan ?? 'PC-'.$item->id }}</td>
                                            <td class="whitespace-nowrap px-4 py-4">
                                                <span class="block font-medium">{{ $item->nasabah?->user?->nama_lengkap ?? '-' }}</span>
                                                <span class="text-xs text-[#78857d]">{{ $item->nasabah?->no_rekening ?? '-' }}</span>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-4 font-medium">Rp {{ number_format((float) $item->nominal, 0, ',', '.') }}</td>
                                            <td class="whitespace-nowrap px-4 py-4">{{ $item->metode_pencairan ?? 'Tunai' }}</td>
                                            <td class="whitespace-nowrap px-4 py-4">{{ $item->created_at?->format('d M Y') ?? '-' }}</td>
                                            <td class="whitespace-nowrap px-4 py-4">
                                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $item->status === 'Selesai' ? 'bg-[#e7f2e9] text-[#28704f]' : ($item->status === 'Disetujui' ? 'bg-blue-50 text-blue-700' : ($item->status === 'Ditolak' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-800')) }}">{{ $item->status }}</span>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-4">
                                                @if ($item->status === 'Diajukan')
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <form method="POST" action="{{ url('/pencairan/' . $item->id . '/setujui') }}">
                                                            @csrf
                                                            <button type="submit" class="rounded-lg bg-[#e8f3e9] px-3 py-1.5 text-xs font-semibold text-[#087a59] hover:bg-[#d6ebd9]">Setujui</button>
                                                        </form>
                                                        <details class="relative">
                                                            <summary class="cursor-pointer list-none rounded-lg border border-[#f2c6c2] px-3 py-1.5 text-xs font-semibold text-[#9a3b33] hover:bg-red-50">Tolak</summary>
                                                            <form method="POST" action="{{ url('/pencairan/' . $item->id . '/tolak') }}" class="mt-2 flex items-center gap-2">
                                                                @csrf
                                                                <input type="text" name="alasan" required placeholder="Alasan penolakan..." class="w-44 rounded-lg border border-[#dce4dc] px-2.5 py-1.5 text-xs">
                                                                <button type="submit" style="background-color: #9a3b33; color: #ffffff;" class="shrink-0 rounded-lg bg-red-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-800">Kirim</button>
                                                            </form>
                                                        </details>
                                                    </div>
                                                @elseif ($item->status === 'Disetujui')
                                                    <span class="text-xs text-[#738078]">Menunggu serah terima kode</span>
                                                @elseif ($item->status === 'Ditolak')
                                                    <span class="text-xs text-[#9a3b33]">{{ $item->alasan_penolakan ?? 'Ditolak' }}</span>
                                                @else
                                                    <span class="text-xs text-[#28704f]">Selesai {{ $item->selesai_at?->format('d/m/Y') }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-4 py-8 text-center text-sm text-[#78857d]">Belum ada pengajuan pencairan.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if (isset($pencairanList))
                            <div class="flex items-center justify-between border-t border-[#edf0eb] px-4 py-3 text-xs text-[#78857d]">
                                <span>Menampilkan {{ $pencairanList->count() }} dari {{ $pencairanList->total() }} data</span>
                                <div class="flex items-center gap-2">
                                    @if ($pencairanList->onFirstPage())
                                        <span class="rounded-lg border border-[#e3e9e2] px-3 py-1.5 opacity-50">‹ Sebelumnya</span>
                                    @else
                                        <a href="{{ $pencairanList->previousPageUrl() }}" class="rounded-lg border border-[#e3e9e2] px-3 py-1.5 hover:bg-[#f4f7f3]">‹ Sebelumnya</a>
                                    @endif
                                    @if ($pencairanList->hasMorePages())
                                        <a href="{{ $pencairanList->nextPageUrl() }}" class="rounded-lg border border-[#e3e9e2] px-3 py-1.5 hover:bg-[#f4f7f3]">Berikutnya ›</a>
                                    @else
                                        <span class="rounded-lg border border-[#e3e9e2] px-3 py-1.5 opacity-50">Berikutnya ›</span>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </section>
                    <script>
                        (function () {
                            const btn = document.getElementById('cek-kode-btn');
                            const input = document.getElementById('cek-kode-input');
                            const errEl = document.getElementById('cek-kode-error');
                            const resEl = document.getElementById('cek-kode-result');
                            const form = document.getElementById('serah-terima-form');
                            if (!btn || !input) return;

                            btn.addEventListener('click', async function () {
                                const kode = input.value.trim();
                                errEl.classList.add('hidden');
                                resEl.classList.add('hidden');
                                if (!kode) {
                                    errEl.textContent = 'Masukkan kode verifikasi terlebih dahulu.';
                                    errEl.classList.remove('hidden');
                                    return;
                                }

                                try {
                                    const response = await fetch('{{ url('/pencairan/cek-kode') }}', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                        },
                                        body: JSON.stringify({ kode_verifikasi: kode })
                                    });
                                    const data = await response.json();
                                    if (!response.ok) {
                                        errEl.textContent = data.message || 'Kode verifikasi tidak valid.';
                                        errEl.classList.remove('hidden');
                                        return;
                                    }

                                    document.getElementById('ck-no').textContent = data.no_pengajuan || ('PC-' + data.id);
                                    document.getElementById('ck-nasabah').textContent = data.nasabah || '-';
                                    document.getElementById('ck-rek').textContent = data.no_rekening || '';
                                    document.getElementById('ck-nominal').textContent = 'Rp ' + Number(data.nominal || 0).toLocaleString('id-ID');
                                    document.getElementById('ck-status').textContent = data.status || '-';
                                    document.getElementById('serah-terima-kode').value = kode.toUpperCase();
                                    form.action = '{{ url('/pencairan') }}/' + data.id + '/selesai';
                                    resEl.classList.remove('hidden');
                                } catch (e) {
                                    errEl.textContent = 'Gagal menghubungi server.';
                                    errEl.classList.remove('hidden');
                                }
                            });
                        })();
                    </script>
                @elseif ($tablePage && $path !== 'portal/bendahara/kas')
                    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                        <div><p class="text-sm font-semibold text-[#168262]">{{ $tablePage['role'] }}</p><h1 class="mt-1 text-3xl font-semibold tracking-tight">{{ $tablePage['title'] }}</h1><p class="mt-2 max-w-3xl text-sm leading-6 text-[#738078]">{{ $tablePage['description'] }}</p></div>
                        @if ($path === 'portal/petugas_piket/input-setoran')
                            <a href="#form-setoran" class="rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white">Input Setoran</a>
                        @elseif ($path === 'portal/admin/harga-acuan')
                            <button class="rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white">+ Tambah Sandi</button>
                        @elseif ($path === 'portal/admin/pengguna')
                            <button class="rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white">+ Tambah Pengguna</button>
                        @elseif ($path === 'portal/admin/buku-tabungan')
                            <button class="rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white">+ Tambah Buku Tabungan</button>
                        @endif
                    </section>
                    @if (in_array($path, ['portal/bendahara/laporan', 'portal/ketua/laporan'], true))
                        <section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#e3e9e2] bg-white p-4">
                            <label class="text-sm font-medium">Periode laporan
                                <select class="ml-2 rounded-lg border border-[#dce4dc] bg-white px-3 py-2"><option>Juni 2025</option><option>Mei 2025</option><option>April 2025</option></select>
                            </label>
                            <button class="rounded-lg border border-[#dce4dc] px-4 py-2 text-sm font-semibold text-[#37614e]">Ekspor Laporan</button>
                        </section>
                    @endif
                    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
                        <div class="flex flex-col gap-3 border-b border-[#edf0eb] p-4 sm:flex-row sm:items-center sm:justify-between">
                            <label class="flex min-w-0 items-center gap-2 rounded-xl border border-[#dce4dc] px-3 py-2.5 sm:w-80">
                                <span class="text-[#87938c]">⌕</span><input class="min-w-0 flex-1 border-0 p-0 text-sm outline-none focus:ring-0" placeholder="Cari data...">
                            </label>
                            <div class="flex flex-wrap items-center gap-2">
                                @if (str_contains($path, 'harga-acuan') || $path === 'portal/bendahara/pendaftaran' || str_contains($path, 'buku-tabungan'))
                                    <select class="rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5 text-sm"><option>Semua kategori</option><option>Kertas</option><option>Plastik</option><option>Logam</option></select>
                                @endif
                                <button class="rounded-xl border border-[#dce4dc] px-3 py-2.5 text-sm text-[#52645c]">Semua status⌄</button>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[720px] text-left text-sm">
                                <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]"><tr>@foreach ($tablePage['headers'] as $header)<th class="px-4 py-4 font-semibold">{{ $header }}</th>@endforeach<th class="px-4 py-4 font-semibold">Aksi</th></tr></thead>
                                <tbody class="divide-y divide-[#edf0eb]">
                                    @foreach ($tablePage['rows'] as $index => $row)
                                        <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                                            @foreach ($row as $cell)
                                                <td class="whitespace-nowrap px-4 py-4 {{ $loop->last ? 'font-medium' : '' }}">{{ $cell }}</td>
                                            @endforeach
                                            <td class="whitespace-nowrap px-4 py-4">
                                                @if (in_array($path, ['portal/bendahara/pendaftaran', 'portal/bendahara/pencairan', 'portal/ketua/pengesahan'], true) && $index === 0)
                                                    <button class="rounded-lg bg-[#e8f3e9] px-3 py-1.5 text-xs font-semibold text-[#087a59]">{{ $path === 'portal/bendahara/pendaftaran' ? 'Verifikasi' : ($path === 'portal/ketua/pengesahan' ? 'Tinjau' : 'Setujui') }}</button>
                                                @else
                                                    @php
                                                        $detailPairs = [];
                                                        foreach ($tablePage['headers'] as $hi => $hLabel) {
                                                            $detailPairs[] = ['label' => $hLabel, 'value' => $row[$hi] ?? '-'];
                                                        }
                                                    @endphp
                                                    <button type="button" class="lihat-detail-btn text-xs font-semibold text-[#087a59] hover:underline" data-title="{{ $tablePage['title'] }}" data-detail='@json($detailPairs)'>Lihat detail</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="flex items-center justify-between border-t border-[#edf0eb] px-4 py-3 text-xs text-[#78857d]">
                            <span>Menampilkan {{ count($tablePage['rows']) }} data</span>
                            <div class="flex items-center gap-1"><button class="rounded-lg border border-[#e3e9e2] px-2.5 py-1.5">‹</button><button class="rounded-lg bg-[#087a59] px-2.5 py-1.5 text-white">1</button><button class="rounded-lg border border-[#e3e9e2] px-2.5 py-1.5">2</button><button class="rounded-lg border border-[#e3e9e2] px-2.5 py-1.5">›</button></div>
                        </div>
                    </section>
                @elseif ($path === 'portal/nasabah/pencairan')
                    @php
                        $saldoTersedia = (float) ($nasabahSummary['saldo_tersedia'] ?? 0);
                        $saldoFix = (float) ($nasabahSummary['saldo_fix_total'] ?? 0);
                        $saldoTertahan = (float) ($nasabahSummary['saldo_tertahan_pencairan'] ?? 0);
                        $maxNominal = (int) floor($saldoTersedia);
                    @endphp
                    <section><p class="text-sm font-semibold text-[#168262]">Nasabah</p><h1 class="mt-1 text-3xl font-semibold">Pencairan Saldo</h1><p class="mt-2 text-sm text-[#738078]">Ajukan pencairan dari Saldo Fix yang tersedia.</p></section>
                    @if (session('success'))
                        <div class="rounded-xl border border-[#cce5d0] bg-[#eaf4ed] px-4 py-3 text-sm font-medium text-[#087a59]">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="rounded-xl border border-[#f2c6c6] bg-[#fdf2f2] px-4 py-3 text-sm font-medium text-[#b42318]">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="rounded-xl border border-[#f2c6c6] bg-[#fdf2f2] px-4 py-3 text-sm font-medium text-[#b42318]">{{ $errors->first() }}</div>
                    @endif
                    <div class="grid gap-6 xl:grid-cols-[0.85fr_1.15fr]">
                        <section class="space-y-5">
                            <div class="rounded-2xl bg-[#0b684e] p-6 text-white">
                                <span class="text-sm text-white/75">Saldo Tersedia</span>
                                <strong class="mt-2 block text-3xl">Rp {{ number_format($saldoTersedia, 0, ',', '.') }}</strong>
                                <span class="mt-2 block text-xs text-white/75">Dari Saldo Fix Rp {{ number_format($saldoFix, 0, ',', '.') }}@if ($saldoTertahan > 0) · Tertahan Rp {{ number_format($saldoTertahan, 0, ',', '.') }}@endif</span>
                            </div>
                            <form method="POST" action="{{ url('/pencairan/ajukan') }}" class="space-y-4 rounded-2xl border border-[#e3e9e2] bg-white p-5">
                                @csrf
                                <div><h2 class="text-lg font-semibold">Ajukan Pencairan</h2><p class="mt-1 text-sm text-[#738078]">Minimal Rp 1.000 dan tidak boleh melebihi saldo tersedia.</p></div>
                                <label class="block text-sm font-medium">Nominal pencairan
                                    <div class="mt-2 flex rounded-xl border border-[#dce4dc]"><span class="border-r border-[#dce4dc] px-3 py-3 text-[#738078]">Rp</span><input id="pencairan-nominal" type="number" name="nominal" min="1000" step="1" value="{{ old('nominal') }}" required class="min-w-0 flex-1 rounded-r-xl px-3 py-3" placeholder="0"></div>
                                    <span class="mt-1 block text-xs text-[#87938c]">Maksimal Rp {{ number_format($maxNominal, 0, ',', '.') }} (Saldo Tersedia)</span>
                                </label>
                                <button type="button" onclick="document.getElementById('pencairan-nominal').value = '{{ $maxNominal }}'" class="text-sm font-semibold text-[#087a59]">Pakai semua saldo</button>
                                <label class="block text-sm font-medium">Metode pencairan
                                    <select name="metode_pencairan" class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-3">
                                        <option value="Tunai" @selected(old('metode_pencairan', 'Tunai') === 'Tunai')>Tunai di loket</option>
                                        <option value="Transfer" @selected(old('metode_pencairan') === 'Transfer')>Transfer</option>
                                    </select>
                                </label>
                                <label class="block text-sm font-medium">Tujuan transfer / catatan (opsional)
                                    <input type="text" name="tujuan_transfer" value="{{ old('tujuan_transfer') }}" maxlength="120" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-3 py-3" placeholder="Nomor rekening / e-wallet jika transfer...">
                                </label>
                                <button type="submit" class="w-full rounded-xl bg-[#087a59] px-4 py-3 font-semibold text-white hover:bg-[#066348]">Ajukan Pencairan</button>
                            </form>
                        </section>
                        <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
                            <h2 class="text-lg font-semibold">Riwayat Pencairan</h2><p class="mt-1 text-sm text-[#738078]">Daftar pengajuan pencairan Anda.</p>
                            <div class="mt-5 space-y-4">
                                @forelse ($riwayatPencairan ?? [] as $item)
                                    @php
                                        $badgeClass = match($item->status) {
                                            'Disetujui' => 'bg-[#e7f2e9] text-[#28704f]',
                                            'Selesai' => 'bg-[#dcefe0] text-[#087a59]',
                                            'Ditolak' => 'bg-[#fdf2f2] text-[#b42318]',
                                            default => 'bg-[#fef6e7] text-[#9a6700]',
                                        };
                                    @endphp
                                    <div class="rounded-xl border border-[#e3e9e2] bg-[#f8faf7] p-4">
                                        <div class="flex items-center justify-between gap-3">
                                            <span>
                                                <strong class="block text-sm">{{ $item->no_pengajuan ?? ('PC-' . $item->id) }}</strong>
                                                <span class="text-xs text-[#738078]">Rp {{ number_format((float) $item->nominal, 0, ',', '.') }} · {{ $item->metode_pencairan }} · {{ $item->created_at?->format('d M Y H:i') }}</span>
                                            </span>
                                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $badgeClass }}">{{ $item->status }}</span>
                                        </div>
                                        @if ($item->status === 'Disetujui' && $item->kode_verifikasi)
                                            <div class="mt-3 rounded-xl border border-[#dce9dd] bg-white p-3">
                                                <span class="text-xs text-[#738078]">Kode verifikasi serah terima</span>
                                                <strong class="mt-1 block text-xl tracking-[0.2em] text-[#087a59]">{{ $item->kode_verifikasi }}</strong>
                                                <p class="mt-1 text-xs leading-5 text-[#738078]">Tunjukkan kode ini kepada Bendahara saat menerima dana agar status menjadi Selesai.</p>
                                            </div>
                                        @endif
                                        @if ($item->status === 'Ditolak' && $item->alasan_tolak)
                                            <p class="mt-2 text-xs text-[#b42318]">Alasan ditolak: {{ $item->alasan_tolak }}</p>
                                        @endif
                                    </div>
                                @empty
                                    <div class="rounded-xl bg-[#f5f8f4] p-6 text-center text-sm text-[#738078]">Belum ada pengajuan pencairan.</div>
                                @endforelse
                            </div>
                        </section>
                    </div>
                @elseif ($path === 'portal/petugas_piket/input-setoran')
                    <section><p class="text-sm font-semibold text-[#168262]">Petugas Piket</p><h1 class="mt-1 text-3xl font-semibold">Input Setoran</h1><p class="mt-2 text-sm text-[#738078]">Catat nasabah, pemeriksaan awal, dan hasil penimbangan.</p></section>
                    @if (session('success'))
                        <div class="rounded-xl border border-[#cce5d0] bg-[#eaf4ed] px-4 py-3 text-sm font-medium text-[#087a59]">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="rounded-xl border border-[#f2c6c6] bg-[#fdf2f2] px-4 py-3 text-sm font-medium text-[#b42318]">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="rounded-xl border border-[#f2c6c6] bg-[#fdf2f2] px-4 py-3 text-sm font-medium text-[#b42318]">{{ $errors->first() }}</div>
                    @endif
                    <form method="POST" action="{{ url('/setoran/simpan') }}" class="grid gap-5 xl:grid-cols-2">
                        @csrf
                        <section class="space-y-5 rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
                            <div>
                                <h2 class="text-lg font-semibold">01 · Nasabah</h2>
                                <p class="mt-1 text-sm text-[#738078]">Cari dan pilih nasabah aktif.</p>
                                <input id="nasabah-filter" type="text" class="mt-4 w-full rounded-xl border border-[#dce4dc] px-4 py-2.5 text-sm" placeholder="Filter nama atau nomor rekening...">
                                <select id="nasabah-select" name="nasabah_id" required class="mt-3 w-full rounded-xl border border-[#dce4dc] bg-white px-4 py-3 text-sm">
                                    <option value="">-- Pilih Nasabah Aktif --</option>
                                    @foreach ($nasabahList ?? [] as $n)
                                        <option value="{{ $n->id }}" @selected((string) old('nasabah_id') === (string) $n->id)>
                                            {{ $n->user?->nama_lengkap }} — {{ $n->no_rekening }} ({{ $n->kategori ?? 'Nasabah' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <h2 class="text-lg font-semibold">02 · Pemeriksaan awal</h2>
                                <p class="mt-1 text-sm text-[#738078]">Pastikan kondisi sampah sesuai prosedur layanan.</p>
                                <div class="mt-3 space-y-2 text-sm text-[#40554b]">
                                    <label class="flex gap-2"><input type="checkbox" checked required class="accent-[#087a59]"> Kondisi sampah sesuai</label>
                                    <label class="flex gap-2"><input type="checkbox" checked required class="accent-[#087a59]"> Sampah dapat diterima</label>
                                    <label class="flex gap-2"><input type="checkbox" checked required class="accent-[#087a59]"> Pemeriksaan selesai</label>
                                </div>
                            </div>
                        </section>
                        <section id="form-setoran" class="space-y-4 rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
                            <div><h2 class="text-lg font-semibold">03 · Rincian penimbangan</h2><p class="mt-1 text-sm text-[#738078]">Masukkan sandi dan berat dalam kilogram (maksimal 3 angka desimal).</p></div>
                            <div id="setoran-items" class="space-y-4">
                                <div class="setoran-row space-y-3 rounded-xl border border-[#edf0eb] bg-[#fafbf9] p-4" data-index="0">
                                    <label class="block text-sm font-medium">Sandi
                                        <select name="items[0][sandi_id]" required class="setoran-sandi mt-2 w-full rounded-xl border border-[#dce4dc] bg-white px-4 py-3">
                                            <option value="" data-harga="0">-- Pilih Sandi Sampah --</option>
                                            @foreach ($sandiList ?? [] as $s)
                                                <option value="{{ $s->id }}" data-harga="{{ $s->harga_acuan }}" @selected((string) old('items.0.sandi_id') === (string) $s->id)>
                                                    {{ $s->kode }} — {{ $s->jenis }} (Rp {{ number_format((float) $s->harga_acuan, 0, ',', '.') }}/kg)
                                                </option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="block text-sm font-medium">Berat (kg)
                                        <input type="number" name="items[0][berat_kg]" step="0.001" min="0.001" value="{{ old('items.0.berat_kg') }}" required placeholder="Contoh: 2.500" class="setoran-berat mt-2 w-full rounded-xl border border-[#dce4dc] bg-white px-4 py-3">
                                    </label>
                                    <div class="grid grid-cols-2 gap-3">
                                        <div class="rounded-xl bg-[#f5f8f4] p-3"><span class="text-xs text-[#738078]">Harga acuan</span><strong class="row-harga mt-1 block text-sm">Rp 0/kg</strong></div>
                                        <div class="rounded-xl bg-[#eaf4ed] p-3"><span class="text-xs text-[#738078]">Estimasi</span><strong class="row-estimasi mt-1 block text-sm">Rp 0</strong></div>
                                    </div>
                                </div>
                            </div>
                            <button type="button" id="add-setoran-row" class="text-sm font-semibold text-[#087a59]">+ Tambah Sandi</button>
                            <div class="rounded-xl border border-[#e3e9e2] p-4">
                                <p class="flex justify-between text-sm"><span>Total berat</span><strong id="total-berat">0,000 kg</strong></p>
                                <p class="mt-2 flex justify-between text-sm"><span>Estimasi total</span><strong id="total-estimasi">Rp 0</strong></p>
                                <span class="mt-2 block text-xs text-[#87938c]">Estimasi, tidak mengikat</span>
                            </div>
                            <p class="text-xs leading-5 text-[#87938c]">Petugas pencatat: {{ auth()->user()->nama_lengkap ?? 'Petugas Piket' }}. Transaksi otomatis terikat ke akun petugas yang sedang masuk.</p>
                            <button type="submit" class="w-full rounded-xl bg-[#087a59] px-4 py-3 font-semibold text-white hover:bg-[#066348]">Simpan Setoran</button>
                        </section>
                    </form>
                    <script>
                        (function () {
                            const filterInput = document.getElementById('nasabah-filter');
                            const nasabahSelect = document.getElementById('nasabah-select');
                            if (filterInput && nasabahSelect) {
                                const allOptions = Array.from(nasabahSelect.options);
                                filterInput.addEventListener('input', function () {
                                    const q = this.value.trim().toLowerCase();
                                    allOptions.forEach(function (opt, idx) {
                                        if (idx === 0) return;
                                        opt.hidden = q !== '' && !opt.text.toLowerCase().includes(q);
                                    });
                                });
                            }

                            const itemsContainer = document.getElementById('setoran-items');
                            const addBtn = document.getElementById('add-setoran-row');
                            const totalBeratEl = document.getElementById('total-berat');
                            const totalEstimasiEl = document.getElementById('total-estimasi');
                            if (!itemsContainer) return;

                            let rowIndex = 1;

                            function recalc() {
                                let totalBerat = 0;
                                let totalEstimasi = 0;
                                itemsContainer.querySelectorAll('.setoran-row').forEach(function (row) {
                                    const sel = row.querySelector('.setoran-sandi');
                                    const inp = row.querySelector('.setoran-berat');
                                    const hargaEl = row.querySelector('.row-harga');
                                    const estEl = row.querySelector('.row-estimasi');

                                    const opt = sel && sel.selectedOptions ? sel.selectedOptions[0] : null;
                                    const harga = opt ? parseFloat(opt.getAttribute('data-harga') || '0') : 0;
                                    const berat = inp ? parseFloat(inp.value || '0') : 0;
                                    const validBerat = isNaN(berat) || berat < 0 ? 0 : berat;
                                    const est = Math.round(harga * validBerat);

                                    if (hargaEl) hargaEl.textContent = 'Rp ' + Math.round(harga).toLocaleString('id-ID') + '/kg';
                                    if (estEl) estEl.textContent = 'Rp ' + est.toLocaleString('id-ID');

                                    totalBerat += validBerat;
                                    totalEstimasi += est;
                                });

                                if (totalBeratEl) totalBeratEl.textContent = totalBerat.toFixed(3).replace('.', ',') + ' kg';
                                if (totalEstimasiEl) totalEstimasiEl.textContent = 'Rp ' + totalEstimasi.toLocaleString('id-ID');
                            }

                            itemsContainer.addEventListener('change', recalc);
                            itemsContainer.addEventListener('input', recalc);

                            if (addBtn) {
                                addBtn.addEventListener('click', function () {
                                    const firstRow = itemsContainer.querySelector('.setoran-row');
                                    if (!firstRow) return;
                                    const clone = firstRow.cloneNode(true);
                                    const idx = rowIndex++;
                                    clone.setAttribute('data-index', String(idx));

                                    const sel = clone.querySelector('.setoran-sandi');
                                    const inp = clone.querySelector('.setoran-berat');
                                    if (sel) {
                                        sel.name = 'items[' + idx + '][sandi_id]';
                                        sel.selectedIndex = 0;
                                    }
                                    if (inp) {
                                        inp.name = 'items[' + idx + '][berat_kg]';
                                        inp.value = '';
                                    }

                                    const removeBtn = document.createElement('button');
                                    removeBtn.type = 'button';
                                    removeBtn.className = 'text-xs font-semibold text-[#b42318]';
                                    removeBtn.textContent = 'Hapus item';
                                    removeBtn.addEventListener('click', function () {
                                        clone.remove();
                                        recalc();
                                    });
                                    clone.appendChild(removeBtn);

                                    itemsContainer.appendChild(clone);
                                    recalc();
                                });
                            }

                            recalc();
                        })();
                    </script>
                @elseif (in_array($path, ['portal/bendahara/impor', 'portal/admin/impor'], true))
                    <section>
                        <p class="text-sm font-semibold text-[#168262]">{{ $role['label'] }}</p>
                        <h1 class="mt-1 text-3xl font-semibold">Impor Data Keanggotaan</h1>
                        <p class="mt-2 max-w-3xl text-sm leading-6 text-[#738078]">Unggah file CSV sesuai template (<code>nama_lengkap, email, no_hp, nim_nip_identitas, kategori, alamat</code>), lakukan validasi dan pratinjau, lalu konfirmasi impor.</p>
                    </section>
                    <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-7">
                        <div class="grid gap-2 sm:grid-cols-4">
                            @foreach (['Unggah CSV', 'Validasi Kolom & Duplikat', 'Pratinjau Hasil', 'Konfirmasi Impor'] as $step)
                                <div class="rounded-xl {{ $loop->first ? 'bg-[#eaf4ed] text-[#087a59]' : 'bg-[#f7f9f6] text-[#758279]' }} p-3 text-center text-xs font-semibold">
                                    <span class="mx-auto mb-2 flex size-7 items-center justify-center rounded-full bg-white">{{ $loop->iteration }}</span>{{ $step }}
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-7 rounded-2xl border-2 border-dashed border-[#cbd9cc] bg-[#f9fbf8] px-5 py-10 text-center">
                            <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-[#e7f2e9] text-2xl text-[#087a59]">↑</span>
                            <h2 class="mt-4 text-lg font-semibold">Unggah data keanggotaan (.csv)</h2>
                            <p class="mt-2 text-xs text-[#738078]">Kolom wajib: <code>nama_lengkap, email, no_hp</code>. Opsional: <code>nim_nip_identitas, kategori, alamat</code>.</p>
                            <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                                <input id="impor-file-input" type="file" accept=".csv,.txt" class="rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-xs">
                                <button id="impor-preview-btn" type="button" class="rounded-xl bg-[#087a59] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#066849]">Periksa &amp; Pratinjau</button>
                            </div>
                        </div>
                        <div id="impor-feedback" class="mt-4 hidden rounded-xl px-4 py-3 text-sm"></div>
                        <div id="impor-preview-box" class="mt-6 hidden space-y-4">
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div class="rounded-xl bg-[#f5f8f4] p-4"><span class="text-xs text-[#738078]">Total Baris</span><strong id="imp-total" class="mt-1 block text-xl">0</strong></div>
                                <div class="rounded-xl bg-[#e7f2e9] p-4"><span class="text-xs text-[#28704f]">Valid (Siap Diimpor)</span><strong id="imp-valid" class="mt-1 block text-xl text-[#087a59]">0</strong></div>
                                <div class="rounded-xl bg-[#fdf2f2] p-4"><span class="text-xs text-[#b42318]">Ditolak / Duplikat</span><strong id="imp-tolak" class="mt-1 block text-xl text-[#b42318]">0</strong></div>
                            </div>
                            <div id="imp-errors-wrap" class="hidden overflow-x-auto rounded-xl border border-[#f2c6c2]">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-[#fdf2f2] text-[#b42318]"><tr><th class="px-3 py-2">Baris</th><th class="px-3 py-2">Email</th><th class="px-3 py-2">Alasan Ditolak</th></tr></thead>
                                    <tbody id="imp-errors-body" class="divide-y divide-[#f8dada]"></tbody>
                                </table>
                            </div>
                            <div class="flex justify-end">
                                <button id="impor-confirm-btn" type="button" class="rounded-xl bg-[#087a59] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#066849]">Konfirmasi &amp; Simpan Data Valid</button>
                            </div>
                        </div>
                    </section>
                    <script>
                        (function () {
                            const fileInput = document.getElementById('impor-file-input');
                            const previewBtn = document.getElementById('impor-preview-btn');
                            const confirmBtn = document.getElementById('impor-confirm-btn');
                            const fb = document.getElementById('impor-feedback');
                            const box = document.getElementById('impor-preview-box');
                            if (!previewBtn || !fileInput) return;

                            let lastPreview = null;

                            function showMsg(msg, isError) {
                                fb.textContent = msg;
                                fb.className = 'mt-4 rounded-xl px-4 py-3 text-sm font-medium ' + (isError ? 'border border-[#f2c6c2] bg-[#fdf1f0] text-[#9a3b33]' : 'border border-[#b7dec2] bg-[#edf7ef] text-[#1b5e3b]');
                                fb.classList.remove('hidden');
                            }

                            previewBtn.addEventListener('click', async function () {
                                fb.classList.add('hidden');
                                box.classList.add('hidden');
                                if (!fileInput.files || !fileInput.files.length) {
                                    showMsg('Pilih file CSV terlebih dahulu.', true);
                                    return;
                                }
                                const fd = new FormData();
                                fd.append('file', fileInput.files[0]);

                                const res = await fetch('{{ url('/impor-keanggotaan/pratinjau') }}', {
                                    method: 'POST',
                                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                    body: fd
                                });
                                const data = await res.json();
                                if (!res.ok) {
                                    showMsg(data.message || 'Gagal memproses pratinjau file.', true);
                                    return;
                                }
                                lastPreview = data;
                                document.getElementById('imp-total').textContent = data.total_baris ?? 0;
                                document.getElementById('imp-valid').textContent = data.jumlah_valid ?? 0;
                                document.getElementById('imp-tolak').textContent = data.jumlah_tolak ?? 0;

                                const errWrap = document.getElementById('imp-errors-wrap');
                                const errBody = document.getElementById('imp-errors-body');
                                errBody.innerHTML = '';
                                if (data.invalid_rows && data.invalid_rows.length) {
                                    data.invalid_rows.forEach(function (r) {
                                        const tr = document.createElement('tr');
                                        tr.innerHTML = '<td class="px-3 py-2">' + r.baris + '</td><td class="px-3 py-2">' + (r.email || '-') + '</td><td class="px-3 py-2">' + r.alasan + '</td>';
                                        errBody.appendChild(tr);
                                    });
                                    errWrap.classList.remove('hidden');
                                } else {
                                    errWrap.classList.add('hidden');
                                }
                                confirmBtn.disabled = !(data.valid_rows && data.valid_rows.length);
                                box.classList.remove('hidden');
                            });

                            if (confirmBtn) {
                                confirmBtn.addEventListener('click', async function () {
                                    if (!lastPreview) return;
                                    const res = await fetch('{{ url('/impor-keanggotaan/konfirmasi') }}', {
                                        method: 'POST',
                                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                        body: JSON.stringify({
                                            nama_file: lastPreview.nama_file,
                                            total_baris: lastPreview.total_baris,
                                            valid_rows: lastPreview.valid_rows,
                                            invalid_rows: lastPreview.invalid_rows || []
                                        })
                                    });
                                    const data = await res.json();
                                    if (!res.ok) {
                                        showMsg(data.message || 'Gagal menyimpan data impor.', true);
                                        return;
                                    }
                                    showMsg(data.message || ('Berhasil mengimpor ' + data.berhasil + ' anggota.'), false);
                                    box.classList.add('hidden');
                                });
                            }
                        })();
                    </script>
                @else
                    <section class="rounded-2xl border border-[#e3e9e2] bg-white p-8">
                        <h1 class="text-2xl font-semibold">Halaman tidak ditemukan</h1>
                        <p class="mt-2 text-sm text-[#738078]">Kembali ke dashboard atau pilih menu dari navigasi.</p>
                        <a class="mt-5 inline-block rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white" href="/portal/{{ $roleKey }}/dashboard">Buka Dashboard</a>
                    </section>
                @endif
                    <div id="detail-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
                        <div class="w-full max-w-md rounded-2xl border border-[#e3e9e2] bg-white p-6 shadow-xl">
                            <div class="flex items-start justify-between gap-4 border-b border-[#edf0eb] pb-3">
                                <div>
                                    <p class="text-xs font-semibold text-[#168262]">Detail Data</p>
                                    <h3 id="detail-modal-title" class="mt-0.5 text-lg font-semibold text-[#1d2d25]">Detail</h3>
                                </div>
                                <button type="button" id="detail-modal-close" class="rounded-lg p-1 text-sm text-[#738078] hover:bg-[#f4f7f3]" aria-label="Tutup">✕</button>
                            </div>
                            <dl id="detail-modal-body" class="mt-4 space-y-3 text-sm"></dl>
                            <div class="mt-6 flex justify-end">
                                <button type="button" id="detail-modal-ok" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white hover:bg-[#066348]">Tutup</button>
                            </div>
                        </div>
                    </div>
                    <script>
                        (function () {
                            const modal = document.getElementById('detail-modal');
                            const titleEl = document.getElementById('detail-modal-title');
                            const bodyEl = document.getElementById('detail-modal-body');
                            const closeBtn = document.getElementById('detail-modal-close');
                            const okBtn = document.getElementById('detail-modal-ok');
                            if (!modal || !titleEl || !bodyEl) return;

                            function closeModal() {
                                modal.classList.add('hidden');
                                modal.classList.remove('flex');
                            }

                            document.addEventListener('click', function (e) {
                                const btn = e.target.closest('.lihat-detail-btn');
                                if (!btn) return;

                                titleEl.textContent = btn.getAttribute('data-title') || 'Detail';
                                bodyEl.innerHTML = '';

                                let pairs = [];
                                try {
                                    pairs = JSON.parse(btn.getAttribute('data-detail') || '[]');
                                } catch (err) {
                                    pairs = [];
                                }

                                pairs.forEach(function (item) {
                                    const rowDiv = document.createElement('div');
                                    rowDiv.className = 'flex items-center justify-between gap-4 rounded-xl bg-[#f7f9f6] px-3.5 py-2.5';

                                    const dt = document.createElement('dt');
                                    dt.className = 'text-xs font-medium text-[#738078]';
                                    dt.textContent = item.label || '-';

                                    const dd = document.createElement('dd');
                                    dd.className = 'text-right text-sm font-semibold text-[#1d2d25]';
                                    dd.textContent = item.value !== undefined && item.value !== null ? String(item.value) : '-';

                                    rowDiv.appendChild(dt);
                                    rowDiv.appendChild(dd);
                                    bodyEl.appendChild(rowDiv);
                                });

                                modal.classList.remove('hidden');
                                modal.classList.add('flex');
                            });

                            if (closeBtn) closeBtn.addEventListener('click', closeModal);
                            if (okBtn) okBtn.addEventListener('click', closeModal);
                            modal.addEventListener('click', function (e) {
                                if (e.target === modal) closeModal();
                            });
                            document.addEventListener('keydown', function (e) {
                                if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
                            });
                        })();
                    </script>
            </main>
        </div>
    </div>
@endif
</body>
</html>
