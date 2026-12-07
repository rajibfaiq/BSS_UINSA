# PRD — Sistem Informasi Manajemen Bank Sampah Syariah (BSS) UINSA

Kelompok 6 · Analisis dan Perancangan Sistem · Versi 1.0 (disetujui) · 5 Desember 2026

> Dokumen ini adalah sumber kebenaran perilaku sistem. Disusun dari Bab I (SRS Final) SDD\_FIX, dengan titik-titik ambigu di dalamnya sudah diputuskan dan ditandai **\[K-n\]**. Keputusan K-n sudah disetujui pada 5 Desember 2026 dan berlaku sebagai ketetapan untuk mengaudit SDD dan kode.

## 1. Tujuan dan Latar Belakang

BSS UINSA saat ini mencatat nasabah, setoran, saldo, dan pencairan secara manual (Excel dan buku tabungan fisik), sehingga rawan salah, hilang, dan sulit diaudit. Sistem ini menggantikan pencatatan tersebut agar pengelolaan setoran sampah, periode pengepulan, saldo tabungan, pencairan, dan Kas BSS menjadi akurat, transparan, dapat diaudit, dan memisahkan dana nasabah dari Kas BSS sesuai prinsip syariah.

**Sasaran terukur**

- Input satu setoran selesai ≤ 1 menit.
- Seluruh angka saldo dapat ditelusuri ke transaksi asal dan Audit Log.
- Dana Tabungan Nasabah dan Kas BSS tidak pernah tercampur.

## 2. Ruang Lingkup

**Termasuk:** pendaftaran dan verifikasi nasabah; pencatatan setoran dan void; periode pengepulan otomatis; tarif margin dan finalisasi; buku tabungan digital; pencairan dengan kode verifikasi; master Sandi dan Harga; Kas BSS; Dana Tabungan Nasabah; rekap dan laporan (ekspor Excel/PDF); impor keanggotaan; pengelolaan pengguna dan peran; koreksi buku tabungan; login dan reset kata sandi.

**Tidak termasuk:** payment gateway, integrasi timbangan otomatis (IoT), aplikasi mobile native, notifikasi selain OTP email. Sistem berbasis web, berbahasa Indonesia, dan responsif.

## 3. Peran Pengguna

- **Calon Nasabah:** mendaftar daring dengan bukti bayar; registrasi ulang bila ditolak.
- **Nasabah:** melihat buku tabungan sendiri, mencari riwayat, mengajukan pencairan, menyampaikan kode verifikasi.
- **Petugas Piket:** mencatat setoran; void setoran miliknya sebelum terkunci.
- **Bendahara:** verifikasi pendaftaran, proses dan serah terima pencairan, kelola Kas BSS, pantau periode, pantau Dana Tabungan Nasabah, rekap dan laporan.
- **Ketua BSS:** isi tarif margin, finalisasi periode, lihat rekap dan laporan.
- **Admin:** kelola sandi dan harga, impor keanggotaan, kelola pengguna dan peran, koreksi buku tabungan, reset cadangan.

## 4. Istilah Kunci

- **Sandi:** kode jenis sampah beserta jenis, kategori, dan harga acuan (contoh A1 pada kategori \[A\] Kertas).
- **Harga Acuan:** estimasi harga bagi nasabah, dikelola Admin, bukan harga final.
- **Harga Snapshot:** harga acuan aktif yang disalin ke setoran saat dicatat dan tidak berubah lagi.
- **Estimasi:** berat × Harga Snapshot; sementara, tidak mengikat, bukan Saldo Fix.
- **Periode Pengepulan:** rentang akumulasi setoran valid yang terbentuk otomatis saat total berat ≥ 1.000 kg.
- **Tarif Margin:** margin per kg per sandi pada satu periode, diisi Ketua.
- **Harga Fix:** Harga Snapshot dikurangi Tarif Margin, dihitung saat periode Final.
- **Saldo Fix:** hak nasabah yang sudah final.
- **Saldo Tertahan:** total nominal pencairan berstatus Diajukan atau Disetujui.
- **Saldo Tersedia:** Saldo Fix dikurangi Saldo Tertahan.
- **Dana Tabungan Nasabah:** pencatatan total hak seluruh nasabah, terpisah dari Kas BSS.
- **Kas BSS:** buku kas BSS (margin, donasi, pengeluaran).
- **Audit Log:** jejak aksi kritikal (User ID, waktu, alasan, data sebelum dan sesudah).

## 5. Aturan Perhitungan (inti sistem)

Bagian ini yang paling sering menjadi sumber logika yang salah. Semua modul wajib mengikutinya.

1. **Estimasi setoran** = berat (kg, 3 desimal) × Harga Snapshot setoran itu.
2. **Harga Fix (per setoran)** = Harga Snapshot setoran − Tarif Margin sandi tersebut pada periodenya. **\[K-1\]**
3. **Nilai Final setoran** = berat × Harga Fix.
4. **Saldo Fix nasabah** bertambah sebesar jumlah Nilai Final seluruh setorannya pada periode yang difinalisasi.
5. **Margin periode** = Σ (berat × Harga Snapshot) − Σ Nilai Final seluruh setoran periode itu. Margin dihitung sebagai selisih agar tidak ada selisih pembulatan antara hak nasabah dan Kas BSS.
6. **Saldo Tersedia** = Saldo Fix − Saldo Tertahan, dan tidak boleh negatif.
7. **Pembulatan:** nilai rupiah disimpan 2 desimal, pembulatan half-up per baris setoran. **\[K-5\]**
8. Perubahan Harga Acuan hanya berlaku untuk setoran baru; setoran lama memakai Harga Snapshot-nya.

**Contoh:** setoran A1 17,600 kg, Harga Snapshot Rp1.000, Tarif Margin A1 Rp100. Estimasi Rp17.600. Setelah Final: Harga Fix Rp900, Nilai Final Rp15.840, margin Rp1.760 masuk Kas BSS.

## 6. Status dan Transisi

- **Pendaftaran:** Menunggu Verifikasi → Aktif atau Ditolak. Ditolak → (registrasi ulang) Menunggu Verifikasi.
- **Setoran:** Tercatat → Terkunci (saat periodenya terbentuk) atau Void (hanya sebelum Terkunci). Tidak ada jalur lain.
- **Periode:** Berjalan (akumulasi) → Terbentuk → Final. Tidak ada kembali dari Final.
- **Pencairan:** Diajukan → Disetujui atau Ditolak. Disetujui → Selesai atau Kedaluwarsa. **\[K-4\]**
- **Akun:** Aktif ↔ Nonaktif (diatur Admin; riwayat tetap).

## 7. Alur Utama

**A. Pendaftaran.** Calon Nasabah mengisi formulir dan mengunggah bukti bayar Rp10.000 → Bendahara memeriksa → verifikasi (akun aktif, nomor rekening unik, buku tabungan saldo nol) atau tolak (alasan dicatat) → bila ditolak, registrasi ulang lewat formulir yang sama.

**B. Setoran dan periode.** Petugas memilih nasabah aktif, sandi, dan berat → sistem menyalin Harga Snapshot dan menghitung estimasi → transaksi tersimpan (Tercatat) dan menambah akumulasi periode berjalan → saat akumulasi ≥ 1.000 kg, periode Terbentuk dan seluruh setorannya Terkunci.

**C. Finalisasi.** Ketua mengisi Tarif Margin setiap sandi → Ketua dan Bendahara memeriksa data → Ketua memfinalisasi → sistem (atomik) menghitung Harga Fix dan Nilai Final, menambah Saldo Fix nasabah dan Dana Tabungan Nasabah, serta mencatat margin ke Kas BSS.

**D. Pencairan.** Nasabah mengajukan nominal ≤ Saldo Tersedia → Bendahara menyetujui (kode verifikasi terbit) atau menolak (alasan wajib) → nasabah datang membawa kode → Bendahara memasukkan kode, mencocokkan identitas dan nominal, menyerahkan uang tunai, dan mengonfirmasi → status Selesai dan saldo berkurang.

## 8. Kebutuhan Fungsional

Format: **ID** (Ref SRS) — kebutuhan. *Uji:* kriteria penerimaan. Prioritas M = Must, S = Should, C = Could.

### 8.1 Pendaftaran dan Akun

- **REG-01** (FR-01) M — Formulir daring: nama lengkap, email, no. HP, NIM/NIP/identitas, alamat, kata sandi, konfirmasi kata sandi, unggah bukti bayar Rp10.000. *Uji:* lengkap dan cocok → status Menunggu Verifikasi; kurang atau tidak cocok → ditolak dengan pesan; kata sandi tersimpan sebagai hash.
- **REG-02** (FR-02, FR-03) M — Bendahara membuka detail pendaftaran dan bukti bayar, lalu memverifikasi: status Aktif, akun nasabah aktif, nomor rekening unik otomatis, buku tabungan saldo nol, verifikator dan waktu tercatat. *Uji:* nomor rekening tidak duplikat; nasabah dapat login.
- **REG-03** (FR-04) S — Bendahara dapat menolak (alasan dicatat); Calon Nasabah yang ditolak dapat registrasi ulang dengan bukti valid. *Uji:* status Ditolak tersimpan; registrasi ulang masuk kembali ke daftar verifikasi.
- **AUT-01** (FR-31) M — Login dengan email dan kata sandi; hanya akun Aktif; diarahkan ke dashboard sesuai peran. Calon Nasabah yang belum diverifikasi tidak punya akun. *Uji:* kredensial salah dan akun Nonaktif ditolak dengan pesan yang sesuai.
- **AUT-02** (FR-32) M — Reset mandiri lewat OTP email: OTP disimpan sebagai hash, berumur terbatas, sekali pakai; Audit Log. *Uji:* OTP salah, kedaluwarsa, atau terpakai ditolak.
- **AUT-03** (FR-33) S — Reset cadangan oleh Admin setelah verifikasi identitas langsung; Audit Log; kata sandi lama tidak berlaku.
- **AUT-04** (FR-34) M — Kontrol akses berbasis peran (bagian 10). Nasabah hanya mengakses data miliknya, termasuk lewat URL langsung. *Uji:* akses di luar peran → HTTP 403.

### 8.2 Setoran

- **SET-01** (FR-05) M — Petugas memilih nasabah aktif (cari nama atau nomor rekening), sandi, dan berat kg > 0 dengan maksimal 3 desimal. *Uji:* 1,250 diterima; nol, negatif, atau > 3 desimal ditolak; nasabah tidak aktif ditolak.
- **SET-02** (FR-06) M — Sistem menyimpan Harga Snapshot dan menampilkan estimasi berlabel «Estimasi, tidak mengikat». *Uji:* 2,500 kg × Rp1.000 = Rp2.500; perubahan harga kemudian tidak mengubah setoran lama.
- **SET-03** (FR-07) M — Kode nota unik; petugas diambil dari sesi login; status Tercatat; berat valid masuk akumulasi periode berjalan.
- **SET-04** (FR-08) S — Void hanya oleh petugas pencatat, sebelum Terkunci, alasan wajib; baris tidak dihapus; berat Void keluar dari akumulasi. *Uji:* void tanpa alasan, oleh petugas lain, atau pada setoran Terkunci ditolak.
- **SET-05** (FR-23) S — Formulir setoran tidak memiliki opsi donasi.

### 8.3 Periode, Margin, dan Finalisasi

- **PER-01** (FR-11) M — Periode Terbentuk otomatis saat akumulasi berat valid ≥ 1.000 kg. Nota pemicu masuk utuh; setoran berikutnya masuk periode baru. Setoran periode itu menjadi Terkunci. Tidak ada periode manual. *Uji:* akumulasi 999,9 kg → belum terbentuk; nota pemicu tidak terpecah.
- **PER-02** (FR-12) M — Saat periode terbentuk, sistem membuat satu baris tarif per sandi yang muncul dengan total berat dan Tarif Margin NULL.
- **PER-03** (FR-13) M — Ketua mengisi Tarif Margin per kg per sandi sebelum Final. Nilai ≥ 0 dan tidak melebihi Harga Snapshot terendah sandi itu pada periode tersebut. **\[K-1\]** *Uji:* nilai di luar batas ditolak; ubah setelah Final ditolak.
- **PER-04** (FR-14) M — Ketua memfinalisasi setelah pemeriksaan bersama Bendahara. Finalisasi ditolak bila ada tarif NULL atau tidak valid. Hasil: status Final, tanggal dan pengesah tercatat, periode dan setoran terkunci permanen.
- **PER-05** (FR-15, FR-36) M — Saat Final, secara atomik: hitung Harga Fix dan Nilai Final tiap setoran (bagian 5); tambah Saldo Fix nasabah; tambah Dana Tabungan Nasabah; catat margin ke Kas BSS sebagai pemasukan otomatis terkunci. *Uji:* kegagalan di tengah proses membatalkan seluruhnya.
- **PER-06** (US-13) M — Bendahara dapat melihat periode (hanya baca) untuk pemeriksaan sebelum Final.

### 8.4 Pencairan

- **CAI-01** (FR-16) M — Nasabah mengajukan nominal. Nominal > Saldo Tersedia ditolak (tidak disimpan). Pengajuan sah berstatus Diajukan dan nominalnya menjadi Saldo Tertahan. Satu nasabah hanya boleh memiliki satu pengajuan aktif (Diajukan atau Disetujui). **\[K-3\]**
- **CAI-02** (FR-17) M — Bendahara menyetujui (kode verifikasi unik terbit, pemroses dan waktu tercatat; berlaku sampai batas waktu **\[K-4\]**) atau menolak (alasan wajib, tanpa kode, Saldo Tertahan dilepas). *Uji:* tolak tanpa alasan ditolak; pengajuan ditolak tidak punya kode.
- **CAI-03** (FR-18) M — Halaman Serah Terima menerima kode. Bila valid, berstatus Disetujui, dan belum kedaluwarsa → tampil identitas nasabah dan nominal. Selain itu ditolak tanpa menampilkan data apa pun.
- **CAI-04** (FR-19) M — Setelah Bendahara mengonfirmasi penyerahan uang: status Selesai, waktu tercatat, Saldo Fix dan Saldo Tertahan berkurang sebesar nominal, Dana Tabungan Nasabah berkurang, **Kas BSS tidak berubah**. Atomik.
- **CAI-05** **\[K-4\]** M — Pengajuan Disetujui yang melewati masa berlaku kode menjadi Kedaluwarsa dan Saldo Tertahan dilepas.

### 8.5 Master Sandi dan Harga

- **MST-01** (FR-20) M — Seluruh pengguna login dapat melihat dan mencari tabel Sandi dan Harga; non-Admin tidak melihat tombol kelola.
- **MST-02** (FR-21) M — Admin menambah, mengubah, menonaktifkan sandi dan harga; kode unik; sandi yang pernah dipakai transaksi tidak dihapus permanen; perubahan harga hanya untuk setoran baru; non-Admin ditolak termasuk lewat akses langsung.

### 8.6 Kas BSS dan Dana Tabungan Nasabah

- **KAS-01** (FR-22) M — Bendahara mencatat transaksi kas (tanggal, arus masuk/keluar, kategori, keterangan, nominal, referensi); saldo kas dihitung ulang.
- **KAS-02** (FR-23) S — Donasi dicatat Bendahara sebagai pemasukan Kas BSS berketerangan Donasi; tidak pernah masuk Saldo Fix nasabah.
- **KAS-03** (FR-24) S — Bendahara dapat mengedit atau menghapus transaksi kas manual yang belum terkunci, dengan konfirmasi dan Audit Log (sebelum/sesudah). Transaksi terkunci (mis. margin periode Final) hanya diubah lewat transaksi penyesuaian beraudit.
- **DTN-01** (FR-36, FR-37) M — Sistem menyediakan pencatatan total Dana Tabungan Nasabah terpisah dari Kas BSS, dan menampilkan kepada Bendahara total dana, rincian Saldo Fix tiap nasabah, serta riwayat mutasi.

### 8.7 Buku Tabungan, Laporan, dan Ekspor

- **LAP-01** (FR-09, FR-10) M — Buku tabungan nasabah menampilkan Saldo Fix, Saldo Tersedia, setoran menunggu pengepulan (berat per sandi, estimasi berlabel tidak mengikat, status harga), dan riwayat; hanya milik nasabah login. Tersedia pencarian dan filter berdasarkan kata kunci, jenis, dan kategori.
- **LAP-02** (FR-35) M — Laporan Kas/Saldo Tabungan Nasabah memakai dua bagian terpisah. **\[K-2\]** (a) *Mutasi Saldo Fix:* Kredit = Nilai Final setoran, dicatat pada tanggal finalisasi periodenya; Debet = pencairan Selesai; Saldo = saldo sebelumnya + Kredit − Debet. (b) *Setoran Menunggu Pengepulan:* estimasi, tidak masuk saldo berjalan. *Uji:* Saldo akhir mutasi = Saldo Fix pada buku tabungan.
- **LAP-03** (FR-25, FR-26) M/S — Rekap dan laporan keuangan per periode dikelompokkan menurut jenis, kategori, dan sumber dana (tabungan nasabah vs Kas BSS); hak akses Bendahara dan Ketua. Ekspor Excel/PDF; kegagalan ekspor tidak dinyatakan berhasil.

### 8.8 Administrasi

- **ADM-01** (FR-27) C — Impor keanggotaan dari CSV/XLSX sesuai template: validasi format, kolom wajib, keunikan identitas, duplikat; pratinjau dengan baris bermasalah ditandai; simpan hanya baris lolos setelah konfirmasi Admin; ringkasan hasil dan log impor. **\[K-6\]**
- **ADM-02** (FR-28, FR-29) M — Admin membuat dan mengubah akun, menetapkan peran dengan validasi identitas unik (email) dan pemisahan tugas; menonaktifkan akun nasabah yang mengundurkan diri tanpa menghapus riwayat.
- **ADM-03** (FR-30) S — Koreksi buku tabungan oleh Admin dengan alasan dan bukti. Transaksi non-Final dikoreksi langsung; transaksi periode Final hanya lewat penyesuaian khusus yang terhubung ke transaksi asal. Koreksi memperbarui Dana Tabungan Nasabah; kegagalan Audit Log membatalkan seluruh perubahan.

## 9. Aturan Bisnis

- **BR-01** Akun aktif dan nomor rekening unik terbit hanya setelah verifikasi Bendahara.
- **BR-02** Pendaftaran yang ditolak dapat diajukan ulang dengan bukti valid.
- **BR-03** Berat dalam kg, maksimal 3 desimal.
- **BR-04** Estimasi bersifat sementara dan bukan Saldo Fix.
- **BR-05** Void hanya oleh petugas pencatat, sebelum terkunci, alasan wajib, baris tidak dihapus.
- **BR-06** Periode terbentuk otomatis pada akumulasi ≥ 1.000 kg, tanpa periode manual, tanpa memecah nota pemicu.
- **BR-07** Tarif Margin awalnya NULL dan wajib valid sebelum Final.
- **BR-08** Nominal pencairan ≤ Saldo Tersedia; satu pengajuan aktif per nasabah. **\[K-3\]**
- **BR-09** Penolakan pencairan wajib beralasan; kode verifikasi hanya terbit bila disetujui dan punya masa berlaku. **\[K-4\]**
- **BR-10** Hanya Admin mengelola Sandi dan Harga; semua pengguna login dapat melihat.
- **BR-11** Sandi terpakai tidak dihapus permanen; perubahan harga tidak mengubah nominal historis.
- **BR-12** Akun nasabah yang mundur dinonaktifkan, riwayat tetap.
- **BR-13** Kombinasi peran mematuhi pemisahan tugas (mis. Admin dan Ketua BSS tidak dirangkap).
- **BR-14** Koreksi wajib beralasan dan masuk Audit Log; data Final hanya lewat penyesuaian khusus.
- **BR-15** Nasabah hanya melihat buku tabungannya sendiri.
- **BR-16** Dana Tabungan Nasabah dan Kas BSS terpisah; donasi dicatat Bendahara di Kas BSS.
- **BR-17** Reset kata sandi mandiri lewat OTP email; reset Admin sebagai cadangan.
- **BR-18** Hanya margin yang masuk Kas BSS dari proses setoran dan finalisasi; seluruh sisanya adalah hak nasabah.

## 10. Matriks Hak Akses

- **Calon Nasabah:** mendaftar, registrasi ulang.
- **Nasabah:** buku tabungan sendiri, pencarian riwayat, ajukan pencairan, lihat Sandi dan Harga.
- **Petugas Piket:** input setoran, void setoran miliknya, lihat Sandi dan Harga.
- **Bendahara:** verifikasi pendaftaran, proses dan serah terima pencairan, Kas BSS, pantau periode, Dana Tabungan Nasabah, rekap dan laporan, lihat Sandi dan Harga.
- **Ketua BSS:** isi Tarif Margin, finalisasi periode, rekap dan laporan, lihat Sandi dan Harga.
- **Admin:** kelola Sandi dan Harga, impor, pengguna dan peran, koreksi tabungan, reset cadangan.
- **Semua pengguna login:** lihat Sandi dan Harga, reset kata sandi mandiri.

## 11. Kebutuhan Non-Fungsional

- **NFR-01 Sesi:** semua fitur operasional hanya setelah login berbasis sesi/token aman.
- **NFR-02 Keamanan:** kata sandi di-hash (bcrypt/Argon2); HTTPS; API RESTful JSON.
- **NFR-03 Audit Log:** aksi kritikal (setoran, void, pencairan, finalisasi, perubahan harga acuan, koreksi, perubahan kas, reset kata sandi, pengelolaan akun) mencatat User ID, waktu, alasan, sebelum/sesudah. Kegagalan log membatalkan perubahan terkait.
- **NFR-04 Integritas data:** tidak ada penghapusan permanen data transaksi atau akun historis (kecuali transaksi kas manual yang belum terkunci, dengan Audit Log); berat 3 desimal, rupiah 2 desimal; snapshot harga, periode Final, dan data Final tidak dapat diubah langsung (UI maupun SQL).
- **NFR-05 Pemisahan tugas:** daftar kombinasi peran terlarang dapat dikonfigurasi.
- **NFR-06 Kinerja input:** satu setoran ≤ 60 detik.
- **NFR-07 Kinerja muat:** dashboard, buku tabungan, pencarian, tabel sandi ≤ 3 detik; laporan ≤ 5 detik.
- **NFR-08 Usabilitas:** Bahasa Indonesia, responsif, aksi di luar peran tidak ditampilkan, label «Estimasi, tidak mengikat» pada nilai sementara.
- **NFR-09 Transparansi dan syariah:** Harga Acuan, Tarif Margin, dan Harga Fix transparan; dua pencatatan dana terpisah.
- **NFR-10 Keandalan:** basis data relasional terpusat, backup harian otomatis, ketersediaan 99% per bulan.
- **NFR-11 Interoperabilitas:** impor dan ekspor menghasilkan file valid tanpa merusak format data.
- **NFR-12 OTP:** pengiriman lewat SMTP; berumur terbatas, sekali pakai, disimpan sebagai hash.
- **NFR-13 Atomisitas:** finalisasi periode, pencairan selesai, dan koreksi tabungan dijalankan dalam satu transaksi database; semua berhasil atau semua dibatalkan.

## 12. Invarian Sistem (untuk pengujian dan audit)

Kondisi berikut harus selalu benar setelah operasi apa pun. Jadikan ini uji otomatis.

- **I-1:** Σ Saldo Fix seluruh nasabah = total Dana Tabungan Nasabah.
- **I-2:** Untuk setiap periode Final: Σ Nilai Final + margin = Σ (berat × Harga Snapshot).
- **I-3:** Saldo Tersedia ≥ 0 untuk setiap nasabah, setiap saat.
- **I-4:** Finalisasi periode hanya menambah Kas BSS sebesar margin; pencairan Selesai tidak mengubah Kas BSS.
- **I-5:** Saldo akhir Mutasi Saldo Fix nasabah = Saldo Fix nasabah.
- **I-6:** Tidak ada setoran Void atau Tercatat di dalam periode Final; setoran Terkunci selalu milik periode Terbentuk atau Final.
- **I-7:** Kegagalan di tengah finalisasi, pencairan selesai, atau koreksi tidak meninggalkan perubahan sebagian.

## 13. Keputusan yang Telah Disetujui

K-1 sampai K-7 disetujui pada 5 Desember 2026. Rincian K-6 (struktur template impor, identitas pembanding, penanganan duplikat) dan K-7 (masa berlaku OTP) tetap menunggu narasumber dan tahap implementasi, lalu dicatat di sini setelah ditetapkan.

- **K-1:** Harga Fix dihitung per setoran dari Harga Snapshot setoran itu; kolom harga acuan periode hanya ringkasan. *Alasan:* SRS menyimpan snapshot per setoran sekaligus satu harga per sandi per periode, sehingga ambigu bila harga berubah di tengah periode.
- **K-2:** Setoran belum final tidak masuk saldo berjalan; Kredit mutasi memakai Nilai Final (setelah margin), bukan berat × harga acuan seperti contoh FR-35 pada SRS.
- **K-3:** Satu pengajuan pencairan aktif per nasabah.
- **K-4:** Kode verifikasi punya masa berlaku; lama masa berlaku ditetapkan bersama Bendahara (ditetapkan 7 hari). Pengajuan yang kedaluwarsa melepas Saldo Tertahan.
- **K-5:** Aturan pembulatan rupiah (half-up per baris setoran, margin dihitung sebagai selisih).
- **K-6:** Struktur kolom template impor, identitas pembanding, dan penanganan duplikat (masih menunggu konfirmasi narasumber pada SRS).
- **K-7:** Masa berlaku OTP (ditetapkan saat implementasi).

## 14. Kriteria Keberhasilan

- Seluruh invarian I-1 sampai I-7 lulus pada skenario uji uang (finalisasi, pencairan, koreksi).
- Setiap alur pada bagian 7 dapat dijalankan dari awal sampai akhir tanpa kesalahan hitung.
- Setiap temuan audit menunjuk ke satu ID kebutuhan di dokumen ini.
