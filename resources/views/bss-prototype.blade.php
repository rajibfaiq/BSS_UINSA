@php
    $path = trim(request()->path(), '/');
    $isPortal = str_starts_with($path, 'portal/');
    $roleKey = $roleKey ?? (explode('/', $path)[1] ?? '');
    $page = $page ?? (explode('/', $path)[2] ?? '');

    $rolesMeta = [
        'nasabah' => [
            'label' => 'Nasabah',
            'menu' => [
                ['Dashboard', '/portal/nasabah/dashboard'],
                ['Buku Tabungan', '/portal/nasabah/buku-tabungan'],
                ['Pencairan Saldo', '/portal/nasabah/pencairan'],
                ['Sandi dan Harga', '/portal/nasabah/harga-acuan'],
                ['Profil Saya', '/portal/nasabah/profil'],
            ],
        ],
        'petugas' => [
            'label' => 'Petugas Piket',
            'menu' => [
                ['Dashboard', '/portal/petugas/dashboard'],
                ['Input Setoran', '/portal/petugas/input-setoran'],
                ['Riwayat Setoran', '/portal/petugas/riwayat-setoran'],
                ['Sandi dan Harga', '/portal/petugas/harga-acuan'],
            ],
        ],
        'bendahara' => [
            'label' => 'Bendahara',
            'menu' => [
                ['Dashboard', '/portal/bendahara/dashboard'],
                ['Pendaftaran' . (($pendaftaranMenungguCount ?? 0) > 0 ? ' · ' . $pendaftaranMenungguCount : ''), '/portal/bendahara/pendaftaran'],
                ['Sandi dan Harga', '/portal/bendahara/harga-acuan'],
                ['Periode Pengepulan', '/portal/bendahara/periode'],
                ['Pencairan', '/portal/bendahara/pencairan'],
                ['Dana Tabungan Nasabah', '/portal/bendahara/buku-tabungan'],
                ['Kas BSS', '/portal/bendahara/kas'],
                ['Rekap & Laporan', '/portal/bendahara/laporan'],
            ],
        ],
        'admin' => [
            'label' => 'Admin',
            'menu' => [
                ['Dashboard', '/portal/admin/dashboard'],
                ['Sandi dan Harga', '/portal/admin/harga-acuan'],
                ['Pengguna & Peran', '/portal/admin/pengguna'],
                ['Buku Tabungan Nasabah', '/portal/admin/buku-tabungan'],
                ['Impor Data Keanggotaan', '/portal/admin/impor'],
                ['Log Aktivitas / Audit', '/portal/admin/audit'],
            ],
        ],
        'ketua' => [
            'label' => 'Ketua BSS',
            'menu' => [
                ['Dashboard', '/portal/ketua/dashboard'],
                ['Pengesahan Periode', '/portal/ketua/pengesahan'],
                ['Buku Tabungan Nasabah', '/portal/ketua/buku-tabungan'],
                ['Sandi dan Harga', '/portal/ketua/harga-acuan'],
                ['Buku Kas BSS', '/portal/ketua/buku-kas'],
                ['Rekap & Laporan', '/portal/ketua/laporan'],
                ['Audit Log', '/portal/ketua/audit'],
            ],
        ],
    ];

    $roleMeta = $rolesMeta[$roleKey] ?? $rolesMeta['nasabah'];
    $userName = $currentUser->nama_lengkap ?? auth()->user()?->nama_lengkap ?? 'Pengguna';
    $initials = collect(explode(' ', $userName))->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('');

    $screenTitles = [
        'daftar' => 'Pendaftaran Nasabah',
        'cara-daftar' => 'Cara Pendaftaran',
        'profil' => 'Profil BSS',
        'harga-acuan' => 'Sandi dan Harga Acuan',
        'kontak' => 'Kontak BSS UINSA',
        'masuk' => 'Masuk ke Portal BSS',
        'lupa-kata-sandi' => 'Lupa Kata Sandi (OTP)',
        'reset-kata-sandi' => 'Reset Kata Sandi',
        'dashboard' => 'Dashboard ' . $roleMeta['label'],
        'buku-tabungan' => in_array($roleKey, ['bendahara'], true) ? 'Dana Tabungan Nasabah' : 'Buku Tabungan Digital',
        'pencairan' => 'Pencairan Saldo',
        'input-setoran' => 'Input Setoran Sampah',
        'riwayat-setoran' => 'Riwayat Setoran',
        'pendaftaran' => 'Verifikasi Pendaftaran Nasabah',
        'periode' => 'Periode Pengepulan',
        'kas' => 'Kas BSS',
        'buku-kas' => 'Buku Kas BSS',
        'laporan' => 'Rekap & Laporan Keuangan',
        'pengguna' => 'Pengguna & Peran',
        'impor' => 'Impor Data Keanggotaan',
        'audit' => 'Log Aktivitas / Audit',
        'pengesahan' => 'Pengesahan Periode',
    ];
    $pageTitle = $screenTitles[$isPortal ? $page : $path] ?? 'Portal BSS UINSA';
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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
                <a href="/daftar" class="hover:text-[#087a59]">Daftar Nasabah</a>
            </div>
            <div class="flex items-center gap-3">
                @auth
                    <a href="/portal/{{ auth()->user()->role }}/dashboard" class="rounded-full bg-[#087a59] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#066849]">Buka Portal</a>
                @else
                    <a href="/masuk" class="rounded-full bg-[#087a59] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#066849]">Masuk</a>
                @endauth
            </div>
        </nav>
    </header>

    <main class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14">
        @if (session('success'))
            <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-900">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-medium text-red-900">
                {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-900">
                <strong class="block font-semibold">Perhatian:</strong>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($path === 'daftar')
            <div class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
                <section class="space-y-6">
                    <div class="rounded-3xl bg-[#0b684e] p-7 text-white sm:p-9">
                        <a href="/" class="text-sm font-medium text-white/75 hover:text-white">← Kembali ke beranda</a>
                        <p class="mt-8 text-sm font-semibold uppercase tracking-widest text-[#b8e3c9]">Pendaftaran Nasabah</p>
                        <h1 class="mt-3 text-3xl font-semibold sm:text-4xl">Mulai tabungan sampah Anda.</h1>
                        <p class="mt-4 leading-7 text-white/75">Lengkapi formulir dan unggah bukti pembayaran biaya pendaftaran. Bendahara BSS akan memverifikasi pendaftaran dan menerbitkan nomor rekening unik Anda.</p>
                        <div class="mt-8 rounded-2xl bg-white/10 p-5">
                            <span class="text-sm text-white/70">Biaya pendaftaran</span>
                            <strong class="mt-1 block text-3xl">Rp 10.000</strong>
                            <span class="mt-1 block text-sm text-white/70">Dibayarkan sekali saat pendaftaran (unggah bukti bayar).</span>
                        </div>
                    </div>

                    {{-- Cek Status / Registrasi Ulang bagi pendaftar yang ditolak (FR-04 / BR-02) --}}
                    <div class="rounded-3xl border border-[#e3e9e2] bg-white p-6">
                        <h2 class="text-base font-semibold">Cek Status Pendaftaran</h2>
                        <p class="mt-1 text-xs text-[#738078]">Jika pendaftaran Anda sebelumnya ditolak, gunakan email yang sama pada formulir di samping untuk registrasi ulang.</p>
                        <form method="POST" action="/daftar/cek-status" class="mt-4 flex gap-2">
                            @csrf
                            <input type="email" name="email" required placeholder="Masukkan email pendaftaran..." class="min-w-0 flex-1 rounded-xl border border-[#dce4dc] px-3 py-2.5 text-sm outline-none focus:border-[#087a59]">
                            <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#066849]">Cek</button>
                        </form>
                        @if (session('status_pendaftaran_info'))
                            @php($info = session('status_pendaftaran_info'))
                            <div class="mt-4 rounded-xl bg-[#f5f8f4] p-4 text-xs">
                                <p><strong>{{ $info['nama_lengkap'] }}</strong> ({{ $info['email'] }})</p>
                                <p class="mt-1">Status: <span class="font-semibold text-[#087a59]">{{ $info['status'] }}</span></p>
                                @if ($info['status'] === 'Ditolak' && !empty($info['alasan']))
                                    <p class="mt-1 text-red-700">Alasan penolakan: {{ $info['alasan'] }}. Silakan isi ulang formulir dengan bukti bayar yang valid.</p>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>

                <form method="POST" action="/daftar" enctype="multipart/form-data" class="space-y-5 rounded-3xl border border-[#e3e9e2] bg-white p-6 shadow-sm sm:p-8">
                    @csrf
                    <div class="flex gap-3 border-b border-[#edf0eb] pb-4">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#e7f2e9] text-sm font-bold text-[#087a59]">1</span>
                        <div><h2 class="font-semibold">Data diri calon nasabah</h2><p class="mt-1 text-sm text-[#738078]">Seluruh data wajib diisi dengan benar.</p></div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="text-sm font-medium">Nama lengkap
                            <input name="nama_lengkap" required value="{{ old('nama_lengkap') }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal outline-none focus:border-[#087a59]" placeholder="Masukkan nama lengkap">
                        </label>
                        <label class="text-sm font-medium">Kategori
                            <select name="kategori" required class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-white px-4 py-3 font-normal">
                                @foreach (['Mahasiswa', 'Dosen', 'Tenaga Kependidikan', 'Umum'] as $kat)
                                    <option value="{{ $kat }}" @selected(old('kategori') === $kat)>{{ $kat }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-sm font-medium">Email
                            <input type="email" name="email" required value="{{ old('email') }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="nama@uinsa.ac.id">
                        </label>
                        <label class="text-sm font-medium">Nomor HP
                            <input name="no_hp" required value="{{ old('no_hp') }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="08xxxxxxxxxx">
                        </label>
                        <label class="text-sm font-medium">NIM / NIP / No. Identitas
                            <input name="nim_nip_identitas" required value="{{ old('nim_nip_identitas') }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="NIM / NIP / NIK">
                        </label>
                        <label class="text-sm font-medium">Alamat lengkap
                            <input name="alamat" required value="{{ old('alamat') }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="Alamat domisili">
                        </label>
                    </div>

                    <div class="flex gap-3 border-b border-[#edf0eb] pb-4 pt-2">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#e7f2e9] text-sm font-bold text-[#087a59]">2</span>
                        <div><h2 class="font-semibold">Kata sandi akun</h2><p class="mt-1 text-sm text-[#738078]">Minimal 8 karakter dan harus sesuai dengan konfirmasi kata sandi.</p></div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="text-sm font-medium">Kata sandi
                            <input type="password" name="password" required minlength="8" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="Minimal 8 karakter">
                        </label>
                        <label class="text-sm font-medium">Konfirmasi kata sandi (Confirm Password)
                            <input type="password" name="password_confirmation" required minlength="8" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="Ulangi kata sandi">
                        </label>
                    </div>

                    <div class="flex gap-3 border-b border-[#edf0eb] pb-4 pt-2">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#e7f2e9] text-sm font-bold text-[#087a59]">3</span>
                        <div><h2 class="font-semibold">Bukti pembayaran Rp10.000</h2><p class="mt-1 text-sm text-[#738078]">Unggah foto/PDF bukti pembayaran biaya pendaftaran (maks. 5 MB).</p></div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm font-medium">Metode pembayaran
                            <select name="metode_pembayaran" class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-white px-4 py-3 font-normal">
                                <option value="Transfer" @selected(old('metode_pembayaran') === 'Transfer')>Transfer</option>
                                <option value="Tunai di loket" @selected(old('metode_pembayaran') === 'Tunai di loket')>Tunai di loket (unggah kuitansi)</option>
                            </select>
                        </label>
                        <label class="block text-sm font-medium">Unggah bukti pembayaran (JPG/PNG/PDF)
                            <input type="file" name="bukti_pembayaran" required accept=".jpg,.jpeg,.png,.pdf" class="mt-2 block w-full rounded-xl border border-[#dce4dc] px-3 py-2.5 text-xs font-normal">
                        </label>
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-[#087a59] px-5 py-3.5 font-semibold text-white hover:bg-[#066849]">Kirim Pendaftaran</button>
                </form>
            </div>

        @elseif ($path === 'cara-daftar')
            <section class="mx-auto max-w-3xl text-center">
                <p class="text-sm font-bold uppercase tracking-widest text-[#168262]">Cara Pendaftaran</p>
                <h1 class="mt-3 text-4xl font-semibold tracking-tight sm:text-5xl">Menjadi nasabah dalam beberapa langkah.</h1>
                <p class="mt-5 leading-7 text-[#6b7971]">Siapkan data diri dan bukti pembayaran biaya pendaftaran Rp10.000 untuk diverifikasi oleh Bendahara.</p>
            </section>
            <div class="mt-10 grid gap-4 sm:grid-cols-2">
                @foreach ([['01', 'Isi formulir', 'Lengkapi identitas, kontak, kata sandi, dan kategori nasabah.'], ['02', 'Unggah bukti bayar', 'Biaya pendaftaran Rp10.000 melalui Transfer atau Tunai di loket.'], ['03', 'Verifikasi Bendahara', 'Bendahara memeriksa formulir dan bukti pembayaran Anda.'], ['04', 'Akun aktif', 'Nomor rekening unik diterbitkan dan portal nasabah siap digunakan.']] as $step)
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
                <p class="mt-5 leading-7 text-[#6b7971]">Bank Sampah Syariah UINSA di bawah naungan PJ Lab FEBI UINSA melayani pengelolaan sampah terpilah yang transparan dan dapat diaudit.</p>
            </section>
            <section class="mt-12 grid items-center gap-8 rounded-3xl border border-[#e3e9e2] bg-white p-6 sm:p-9 lg:grid-cols-2">
                <img class="h-72 w-full rounded-2xl object-cover" src="https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?auto=format&fit=crop&w=1000&q=85" alt="Kegiatan pemilahan sampah BSS" loading="lazy">
                <div>
                    <h2 class="text-2xl font-semibold">Tertib, transparan, dan prinsip syariah</h2>
                    <p class="mt-4 leading-7 text-[#6b7971]">BSS memisahkan pencatatan Dana Tabungan Nasabah dari Kas BSS, membentuk periode pengepulan otomatis saat akumulasi mencapai ±1 ton (1.000 kg), dan mencatat setiap aksi kritikal pada Audit Log.</p>
                    <ul class="mt-6 space-y-3 text-sm font-medium text-[#37614e]">
                        <li>✓ Harga acuan &amp; tarif margin transparan</li>
                        <li>✓ Pemisahan Dana Tabungan Nasabah &amp; Kas BSS</li>
                        <li>✓ Buku tabungan digital &amp; kode verifikasi pencairan</li>
                    </ul>
                </div>
            </section>

        @elseif ($path === 'harga-acuan')
            @php($sandiList = $publicSandis ?? \App\Models\SandiSampah::aktif()->orderBy('kode')->get())
            <section class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <p class="text-sm font-bold uppercase tracking-widest text-[#168262]">Harga Acuan</p>
                    <h1 class="mt-3 text-4xl font-semibold">Referensi estimasi nilai sampah.</h1>
                    <p class="mt-3 max-w-3xl leading-7 text-[#6b7971]">Harga acuan bersifat estimasi, tidak mengikat. Harga Fix ditetapkan setelah periode pengepulan difinalisasi oleh Ketua BSS.</p>
                </div>
                <form method="GET" action="/harga-acuan" class="flex gap-2">
                    <input name="q" value="{{ request('q') }}" placeholder="Cari sandi/jenis..." class="rounded-xl border border-[#dce4dc] bg-white px-4 py-2.5 text-sm outline-none focus:border-[#087a59]">
                    <button class="rounded-xl bg-[#087a59] px-4 py-2.5 text-sm font-semibold text-white">Cari</button>
                </form>
            </section>
            <div class="overflow-hidden rounded-3xl border border-[#e3e9e2] bg-white">
                <p class="border-b border-amber-100 bg-amber-50 px-5 py-4 text-sm text-amber-900">Estimasi, tidak mengikat — Harga acuan mengikuti perubahan harga pengepul dan bukan merupakan Harga Fix final.</p>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[650px] text-left text-sm">
                        <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#718078]">
                            <tr>
                                <th class="px-5 py-4 font-semibold">Jenis</th>
                                <th class="px-5 py-4 font-semibold">Kategori</th>
                                <th class="px-5 py-4 font-semibold">Kode</th>
                                <th class="px-5 py-4 font-semibold">Harga Acuan/kg</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#edf0eb]">
                            @forelse ($sandiList as $s)
                                <tr class="text-[#40554b]">
                                    <td class="px-5 py-4 font-medium">{{ $s->jenis }}</td>
                                    <td class="px-5 py-4">{{ $s->kategori }}</td>
                                    <td class="px-5 py-4 font-mono font-semibold text-[#087a59]">{{ $s->kode }}</td>
                                    <td class="px-5 py-4">Rp {{ number_format((float) $s->harga_acuan, 2, ',', '.') }}/kg</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-8 text-center text-[#738078]">Data sandi belum tersedia.</td></tr>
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
                    <p class="mt-5 text-sm font-semibold text-[#168262]">Portal pengguna</p>
                    <h1 class="mt-2 text-3xl font-semibold">Masuk ke portal BSS</h1>
                    <p class="mt-3 text-sm leading-6 text-[#738078]">Peran dan dashboard ditentukan otomatis dari akun yang terdaftar.</p>
                </div>
                <form method="POST" action="/masuk" class="mt-7 space-y-4">
                    @csrf
                    <label class="block text-sm font-medium">Email terdaftar
                        <input type="email" name="email" required value="{{ old('email') }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal outline-none focus:border-[#087a59]" placeholder="contoh: nasabah@bss.uinsa.ac.id">
                    </label>
                    <label class="block text-sm font-medium">Kata sandi
                        <input type="password" name="password" required class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal outline-none focus:border-[#087a59]" placeholder="Masukkan kata sandi">
                    </label>
                    <button type="submit" class="w-full rounded-xl bg-[#087a59] px-5 py-3.5 font-semibold text-white hover:bg-[#066849]">Masuk ke Portal →</button>
                    <div class="text-center">
                        <a href="/lupa-kata-sandi" class="text-sm font-medium text-[#087a59] hover:underline">Lupa kata sandi?</a>
                    </div>
                </form>
                <div class="mt-7 border-t border-[#edf0eb] pt-5 text-xs text-[#738078]">
                    <p class="font-semibold text-[#37614e]">Akun Uji Sistem (Kata sandi default: <code>demobss</code>):</p>
                    <ul class="mt-2 grid gap-1 sm:grid-cols-2">
                        <li>• Nasabah: <code>nasabah@bss.uinsa.ac.id</code></li>
                        <li>• Petugas: <code>petugas@bss.uinsa.ac.id</code></li>
                        <li>• Bendahara: <code>bendahara@bss.uinsa.ac.id</code></li>
                        <li>• Ketua BSS: <code>ketua@bss.uinsa.ac.id</code></li>
                        <li>• Admin: <code>admin@bss.uinsa.ac.id</code></li>
                    </ul>
                </div>
            </section>

        @elseif ($path === 'lupa-kata-sandi')
            <section class="mx-auto max-w-lg rounded-3xl border border-[#e3e9e2] bg-white p-7 shadow-sm sm:p-9">
                <a href="/masuk" class="text-sm font-medium text-[#087a59]">← Kembali ke Login</a>
                <h1 class="mt-5 text-2xl font-semibold">Reset Kata Sandi Mandiri</h1>
                <p class="mt-2 text-sm text-[#738078]">Masukkan alamat email terdaftar dan berstatus Aktif untuk menerima kode OTP berumur terbatas.</p>
                <form method="POST" action="/lupa-kata-sandi" class="mt-6 space-y-4">
                    @csrf
                    <label class="block text-sm font-medium">Email terdaftar
                        <input type="email" name="email" required value="{{ old('email') }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal outline-none focus:border-[#087a59]" placeholder="nama@bss.uinsa.ac.id">
                    </label>
                    <button type="submit" class="w-full rounded-xl bg-[#087a59] px-5 py-3.5 font-semibold text-white hover:bg-[#066849]">Kirim Kode OTP ke Email</button>
                </form>
                <p class="mt-5 text-xs text-[#738078]">Sudah memiliki kode OTP? <a href="/reset-kata-sandi" class="font-semibold text-[#087a59] hover:underline">Masukkan kode OTP di sini</a>. Tidak dapat mengakses email? Hubungi Admin untuk reset cadangan.</p>
            </section>

        @elseif ($path === 'reset-kata-sandi')
            <section class="mx-auto max-w-lg rounded-3xl border border-[#e3e9e2] bg-white p-7 shadow-sm sm:p-9">
                <a href="/lupa-kata-sandi" class="text-sm font-medium text-[#087a59]">← Minta ulang OTP</a>
                <h1 class="mt-5 text-2xl font-semibold">Verifikasi OTP &amp; Kata Sandi Baru</h1>
                <p class="mt-2 text-sm text-[#738078]">Masukkan kode OTP 6 digit dari email beserta kata sandi baru Anda.</p>
                <form method="POST" action="/reset-kata-sandi" class="mt-6 space-y-4">
                    @csrf
                    <label class="block text-sm font-medium">Email terdaftar
                        <input type="email" name="email" required value="{{ old('email', request('email')) }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal">
                    </label>
                    <label class="block text-sm font-medium">Kode OTP (6 digit)
                        <input type="text" name="otp" required maxlength="6" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-mono tracking-widest" placeholder="000000">
                    </label>
                    <label class="block text-sm font-medium">Kata sandi baru (minimal 8 karakter)
                        <input type="password" name="password" required minlength="8" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal">
                    </label>
                    <label class="block text-sm font-medium">Konfirmasi kata sandi baru
                        <input type="password" name="password_confirmation" required minlength="8" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal">
                    </label>
                    <button type="submit" class="w-full rounded-xl bg-[#087a59] px-5 py-3.5 font-semibold text-white hover:bg-[#066849]">Perbarui Kata Sandi</button>
                </form>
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
            <span>© {{ date('Y') }} BSS UINSA</span><span>Bank Sampah Syariah · UIN Sunan Ampel Surabaya</span>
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
                        @foreach ($roleMeta['menu'] as $item)
                            <a class="rounded-lg px-3 py-2.5 text-sm hover:bg-[#f1f5ef]" href="{{ $item[1] }}">{{ $item[0] }}</a>
                        @endforeach
                        <form method="POST" action="/keluar" class="mt-1">
                            @csrf
                            <button type="submit" class="w-full rounded-lg px-3 py-2.5 text-left text-sm text-[#9a483e] hover:bg-red-50">Keluar</button>
                        </form>
                    </nav>
                </details>
            </div>
            <div class="hidden items-center gap-3 border-y border-[#edf0eb] px-6 py-4 lg:flex">
                <span class="flex size-10 items-center justify-center rounded-full bg-[#e8f1e8] text-sm font-bold text-[#087a59]">{{ $initials }}</span>
                <span class="min-w-0">
                    <strong class="block truncate text-sm">{{ $userName }}</strong>
                    <span class="text-xs text-[#758279]">{{ $roleMeta['label'] }}</span>
                </span>
            </div>
            <nav class="hidden flex-1 overflow-y-auto px-4 py-5 lg:block" aria-label="Menu portal">
                <p class="px-3 pb-3 text-xs font-bold uppercase tracking-widest text-[#9aa49d]">Menu Utama</p>
                <div class="space-y-1">
                    @foreach ($roleMeta['menu'] as $item)
                        <a class="{{ $path === ltrim($item[1], '/') ? 'bg-[#eaf4ed] font-semibold text-[#087a59]' : 'text-[#53645b] hover:bg-[#f4f7f3]' }} flex rounded-xl px-3 py-2.5 text-sm transition" href="{{ $item[1] }}">{{ $item[0] }}</a>
                    @endforeach
                </div>
            </nav>
            <div class="hidden border-t border-[#edf0eb] p-5 lg:block">
                @if ($currentUser && $currentUser->secondary_role)
                    <div class="mb-3 rounded-xl bg-[#f2f7f1] p-3 text-xs">
                        <span class="text-[#748078]">Akses peran tambahan:</span>
                        <a href="/portal/{{ $currentUser->secondary_role }}/dashboard" class="mt-1 block font-semibold text-[#087a59] hover:underline">Buka Portal {{ ucfirst($currentUser->secondary_role) }} →</a>
                    </div>
                @endif
                <form method="POST" action="/keluar">
                    @csrf
                    <button type="submit" class="w-full rounded-xl border border-red-200 px-3 py-2 text-left text-sm font-medium text-[#9a483e] hover:bg-red-50">Keluar dari portal</button>
                </form>
            </div>
        </aside>

        <div class="min-w-0 flex-1 lg:ml-72">
            <header class="flex items-center justify-between border-b border-[#e5eae4] bg-white px-5 py-4 sm:px-8">
                <div class="text-sm text-[#758279]">
                    <a class="hover:text-[#087a59]" href="/portal/{{ $roleKey }}/dashboard">{{ $roleMeta['label'] }}</a>
                    <span class="px-2">/</span>
                    <span class="font-medium text-[#183b31]">{{ $pageTitle }}</span>
                </div>
                <span class="flex size-10 items-center justify-center rounded-full bg-[#e8f1e8] text-sm font-bold text-[#087a59]">{{ $initials }}</span>
            </header>

            <main class="mx-auto max-w-7xl space-y-6 px-5 py-7 sm:px-8 sm:py-9">
                @if (session('success'))
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-900">
                        {{ session('success') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-medium text-red-900">
                        {{ session('error') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-900">
                        <strong class="block font-semibold">Terjadi kesalahan validasi:</strong>
                        <ul class="mt-1 list-disc pl-5">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (in_array($page, ['harga-acuan', 'laporan', 'audit'], true))
                    @include('portal.shared')
                @elseif ($roleKey === 'nasabah')
                    @include('portal.nasabah')
                @elseif ($roleKey === 'petugas')
                    @include('portal.petugas')
                @elseif ($roleKey === 'bendahara')
                    @include('portal.bendahara')
                @elseif ($roleKey === 'ketua')
                    @include('portal.ketua')
                @elseif ($roleKey === 'admin')
                    @include('portal.admin')
                @endif
            </main>
        </div>
    </div>
@endif
</body>
</html>
