@if ($page === 'dashboard')
    <section>
        <p class="text-sm font-semibold text-[#168262]">Nasabah · {{ $nasabah->no_rekening }}</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight sm:text-4xl">Dashboard Nasabah</h1>
        <p class="mt-2 text-sm text-[#738078]">Ringkasan Saldo Fix, saldo tersedia, dan setoran yang menunggu pengepulan milik Anda.</p>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-sm text-[#718078]">Saldo Rupiah Fix</span>
            <strong class="mt-3 block text-2xl">Rp {{ number_format((float) ($buku?->saldo_fix_total ?? 0), 2, ',', '.') }}</strong>
            <span class="mt-1 block text-xs text-[#89948d]">Hak saldo setelah periode Final</span>
        </article>
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-sm text-[#718078]">Saldo Ditahan</span>
            <strong class="mt-3 block text-2xl">Rp {{ number_format((float) ($buku?->saldo_tertahan_pencairan ?? 0), 2, ',', '.') }}</strong>
            <span class="mt-1 block text-xs text-[#89948d]">Pengajuan pencairan diproses</span>
        </article>
        <article class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-5 shadow-sm">
            <span class="text-sm text-[#087a59]">Saldo Tersedia</span>
            <strong class="mt-3 block text-2xl text-[#087a59]">Rp {{ number_format((float) ($buku?->saldo_tersedia ?? 0), 2, ',', '.') }}</strong>
            <span class="mt-1 block text-xs text-[#53645b]">Saldo Fix dikurangi saldo ditahan</span>
        </article>
        <article class="rounded-2xl border border-amber-200 bg-amber-50/40 p-5 shadow-sm">
            <span class="text-sm text-amber-900">Menunggu Pengepulan</span>
            <strong class="mt-3 block text-2xl">{{ number_format($menungguKg, 3, ',', '.') }} kg</strong>
            <span class="mt-1 block text-xs text-amber-800">Rp {{ number_format($menungguEstimasi, 2, ',', '.') }} (Estimasi, tidak mengikat)</span>
        </article>
    </section>

    <section class="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
        <div class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold">Aktivitas Setoran Terbaru</h2>
                    <p class="mt-1 text-sm text-[#738078]">Setoran Anda yang tercatat atau menunggu pengepulan.</p>
                </div>
                <a class="text-sm font-semibold text-[#087a59]" href="/portal/nasabah/buku-tabungan">Buka Buku Tabungan →</a>
            </div>
            <div class="mt-5 divide-y divide-[#edf0eb]">
                @forelse ($recentSetorans as $st)
                    <div class="flex items-center justify-between gap-4 py-4 first:pt-0 last:pb-0">
                        <div>
                            <strong class="block text-sm">{{ $st->kode_nota }} · {{ $st->sandi?->jenis }} ({{ $st->sandi?->kode }})</strong>
                            <span class="mt-1 block text-xs text-[#738078]">
                                {{ number_format((float) $st->berat_kg, 3, ',', '.') }} kg ·
                                @if ($st->nilai_fix !== null)
                                    Nilai Fix: Rp {{ number_format((float) $st->nilai_fix, 2, ',', '.') }}
                                @else
                                    Rp {{ number_format((float) $st->estimasi_nilai, 2, ',', '.') }} (Estimasi, tidak mengikat)
                                @endif
                            </span>
                        </div>
                        <span class="shrink-0 rounded-full bg-[#edf6ee] px-3 py-1 text-xs font-semibold text-[#28704f]">{{ $st->status }}</span>
                    </div>
                @empty
                    <p class="py-4 text-sm text-[#738078]">Riwayat setoran belum tersedia.</p>
                @endforelse
            </div>
        </div>

        <aside class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="font-semibold">Periode Berjalan</h2>
                    <p class="mt-1 text-sm text-[#738078]">{{ $periodeBerjalan?->kode_periode ?? 'Belum ada periode berjalan' }}</p>
                </div>
                <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">{{ $periodeBerjalan?->status ?? '-' }}</span>
            </div>
            @php($progressPct = $periodeBerjalan ? min(100, round(((float) $periodeBerjalan->total_berat_kg / 1000) * 100, 1)) : 0)
            <div class="mt-5">
                <div class="flex justify-between text-xs text-[#738078]">
                    <span>Akumulasi saat ini</span>
                    <strong>{{ number_format((float) ($periodeBerjalan?->total_berat_kg ?? 0), 3, ',', '.') }} / 1.000 kg</strong>
                </div>
                <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-[#eef2ec]">
                    <div class="h-full rounded-full bg-[#087a59]" style="width: {{ $progressPct }}%"></div>
                </div>
            </div>
            <p class="mt-4 text-xs leading-5 text-[#87938c]">Periode terbentuk otomatis saat akumulasi mencapai ≥ 1.000 kg (±1 ton). Harga acuan hanya estimasi hingga periode Final.</p>
        </aside>
    </section>

@elseif ($page === 'buku-tabungan')
    {{-- UC-03 / FR-09, FR-10, BR-15 --}}
    <section>
        <p class="text-sm font-semibold text-[#168262]">Nasabah · {{ $nasabah->no_rekening }}</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight">Buku Tabungan Digital</h1>
        <p class="mt-2 text-sm text-[#738078]">Menampilkan Saldo Fix, saldo tersedia, setoran menunggu pengepulan, serta riwayat mutasi milik Anda.</p>
    </section>

    <section class="grid gap-4 sm:grid-cols-3">
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5">
            <span class="text-xs font-semibold uppercase text-[#738078]">Saldo Fix</span>
            <strong class="mt-2 block text-2xl">Rp {{ number_format((float) ($buku?->saldo_fix_total ?? 0), 2, ',', '.') }}</strong>
        </article>
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5">
            <span class="text-xs font-semibold uppercase text-[#738078]">Saldo Tertahan Pencairan</span>
            <strong class="mt-2 block text-2xl">Rp {{ number_format((float) ($buku?->saldo_tertahan_pencairan ?? 0), 2, ',', '.') }}</strong>
        </article>
        <article class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-5">
            <span class="text-xs font-semibold uppercase text-[#087a59]">Saldo Tersedia</span>
            <strong class="mt-2 block text-2xl text-[#087a59]">Rp {{ number_format((float) ($buku?->saldo_tersedia ?? 0), 2, ',', '.') }}</strong>
        </article>
    </section>

    {{-- Setoran Menunggu Pengepulan --}}
    <section class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <div class="border-b border-amber-100 bg-amber-50/60 px-5 py-4">
            <h2 class="font-semibold text-amber-950">Setoran Menunggu Pengepulan (Belum Final)</h2>
            <p class="text-xs text-amber-800">Nilai di bawah ini adalah <strong>Estimasi, tidak mengikat</strong> hingga periode pengepulan difinalisasi.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] text-left text-sm">
                <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Kode Nota</th>
                        <th class="px-4 py-3 font-semibold">Tanggal</th>
                        <th class="px-4 py-3 font-semibold">Sandi &amp; Jenis</th>
                        <th class="px-4 py-3 font-semibold">Berat</th>
                        <th class="px-4 py-3 font-semibold">Estimasi Nilai</th>
                        <th class="px-4 py-3 font-semibold">Status Harga</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf0eb]">
                    @forelse ($setoranMenunggu as $sm)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs font-semibold">{{ $sm->kode_nota }}</td>
                            <td class="px-4 py-3">{{ $sm->tanggal_setor?->format('d M Y') }}</td>
                            <td class="px-4 py-3">{{ $sm->sandi?->kode }} — {{ $sm->sandi?->jenis }} ({{ $sm->sandi?->kategori }})</td>
                            <td class="px-4 py-3">{{ number_format((float) $sm->berat_kg, 3, ',', '.') }} kg</td>
                            <td class="px-4 py-3">Rp {{ number_format((float) $sm->estimasi_nilai, 2, ',', '.') }} <span class="block text-[11px] text-amber-700">Estimasi, tidak mengikat</span></td>
                            <td class="px-4 py-3"><span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">{{ $sm->status }} · Harga Acuan</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-6 text-center text-[#738078]">Belum tersedia setoran menunggu pengepulan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Riwayat Mutasi Buku Tabungan (FR-09, FR-10) --}}
    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
        <form method="GET" action="/portal/nasabah/buku-tabungan" class="flex flex-col gap-3 border-b border-[#edf0eb] p-4 sm:flex-row sm:items-center sm:justify-between">
            <input name="q" value="{{ $q }}" placeholder="Cari kode nota, sandi, atau jenis sampah..." class="rounded-xl border border-[#dce4dc] px-4 py-2.5 text-sm outline-none focus:border-[#087a59] sm:w-80">
            <div class="flex flex-wrap items-center gap-2">
                <select name="kategori" class="rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua kategori</option>
                    @foreach (['Kertas', 'Plastik', 'Logam', 'Kaca', 'Lainnya'] as $kat)
                        <option value="{{ $kat }}" @selected($kategori === $kat)>{{ $kat }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua status</option>
                    @foreach (['Tercatat', 'Terkunci', 'Sudah Dikepulkan', 'Void', 'Selesai'] as $st)
                        <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2.5 text-sm font-semibold text-white">Cari &amp; Filter</button>
            </div>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] text-left text-sm">
                <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Tanggal</th>
                        <th class="px-4 py-3 font-semibold">Kode / Ref</th>
                        <th class="px-4 py-3 font-semibold">Sandi dan Berat</th>
                        <th class="px-4 py-3 font-semibold">Debet</th>
                        <th class="px-4 py-3 font-semibold">Kredit</th>
                        <th class="px-4 py-3 font-semibold">Saldo Berjalan</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf0eb]">
                    @forelse ($mutasiRows as $row)
                        <tr class="hover:bg-[#fbfcfa]">
                            <td class="whitespace-nowrap px-4 py-3">{{ $row['tanggal'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">{{ $row['kode_nota'] }}</td>
                            <td class="px-4 py-3">
                                {{ $row['sandi_berat'] }}
                                @if ($row['is_estimasi'])
                                    <span class="block text-[11px] text-amber-700">Estimasi: Rp {{ number_format($row['estimasi'], 2, ',', '.') }} (Estimasi, tidak mengikat)</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-red-700">{{ $row['debet'] > 0 ? 'Rp ' . number_format($row['debet'], 2, ',', '.') : '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-[#087a59]">{{ $row['kredit'] > 0 ? 'Rp ' . number_format($row['kredit'], 2, ',', '.') : '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold">Rp {{ number_format($row['saldo_berjalan'], 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-3"><span class="rounded-full bg-[#edf6ee] px-2.5 py-1 text-xs font-semibold text-[#28704f]">{{ $row['status'] }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-[#738078]">
                                @if ($isFiltered)
                                    data tidak ditemukan.
                                @else
                                    Riwayat transaksi belum tersedia.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

@elseif ($page === 'pencairan')
    {{-- UC-05 / FR-16, FR-17, BR-08 --}}
    @php($saldoTersedia = (float) ($buku?->saldo_tersedia ?? 0))
    <section>
        <p class="text-sm font-semibold text-[#168262]">Nasabah</p>
        <h1 class="mt-1 text-3xl font-semibold">Pencairan Saldo</h1>
        <p class="mt-2 text-sm text-[#738078]">Ajukan pencairan tidak melebihi Saldo Tersedia. Saat disetujui Bendahara, Anda akan menerima kode verifikasi unik serah terima.</p>
    </section>

    <div class="grid gap-6 xl:grid-cols-[0.85fr_1.15fr]">
        <section class="space-y-5">
            <div class="rounded-2xl bg-[#0b684e] p-6 text-white">
                <span class="text-sm text-white/75">Saldo Tersedia</span>
                <strong class="mt-2 block text-3xl">Rp {{ number_format($saldoTersedia, 2, ',', '.') }}</strong>
                <span class="mt-2 block text-xs text-white/75">Dari Saldo Fix Rp {{ number_format((float) ($buku?->saldo_fix_total ?? 0), 2, ',', '.') }} · Tertahan Rp {{ number_format((float) ($buku?->saldo_tertahan_pencairan ?? 0), 2, ',', '.') }}</span>
            </div>

            <form method="POST" action="/pencairan/ajukan" class="space-y-4 rounded-2xl border border-[#e3e9e2] bg-white p-5">
                @csrf
                <div>
                    <h2 class="text-lg font-semibold">Ajukan Pencairan</h2>
                    <p class="mt-1 text-sm text-[#738078]">Nominal akan ditahan sementara hingga diproses Bendahara.</p>
                </div>
                <label class="block text-sm font-medium">Nominal pencairan (Rp)
                    <div class="mt-2 flex rounded-xl border border-[#dce4dc]">
                        <span class="border-r border-[#dce4dc] px-3 py-3 text-[#738078]">Rp</span>
                        <input id="inputNominalPencairan" type="number" step="0.01" min="1" name="nominal" required value="{{ old('nominal') }}" class="min-w-0 flex-1 rounded-r-xl px-3 py-3 outline-none" placeholder="0">
                    </div>
                    <span class="mt-1 block text-xs text-[#87938c]">Maksimal Rp {{ number_format($saldoTersedia, 2, ',', '.') }}</span>
                </label>
                <button type="button" onclick="document.getElementById('inputNominalPencairan').value = {{ $saldoTersedia }}" class="text-sm font-semibold text-[#087a59] hover:underline">Pakai semua saldo tersedia</button>
                <label class="block text-sm font-medium">Metode pencairan
                    <select name="metode" class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-3">
                        <option value="Tunai di loket">Tunai di loket BSS</option>
                        <option value="Transfer">Transfer</option>
                    </select>
                </label>
                <label class="block text-sm font-medium">Catatan (opsional)
                    <textarea name="catatan" rows="2" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-3 py-3" placeholder="Tambahkan catatan...">{{ old('catatan') }}</textarea>
                </label>
                <button type="submit" class="w-full rounded-xl bg-[#087a59] px-4 py-3 font-semibold text-white hover:bg-[#066849]">Kirim Pengajuan Pencairan</button>
            </form>
        </section>

        <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
            <h2 class="text-lg font-semibold">Riwayat Pengajuan Pencairan</h2>
            <p class="mt-1 text-sm text-[#738078]">Sampaikan kode verifikasi unik kepada Bendahara saat serah terima tunai.</p>
            <div class="mt-5 space-y-4">
                @forelse ($pencairans as $p)
                    <div class="rounded-2xl border border-[#edf0eb] bg-[#f8faf7] p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <strong class="block text-sm">{{ $p->kode_pengajuan ?? "PC-{$p->id}" }} · Rp {{ number_format((float) $p->nominal, 2, ',', '.') }}</strong>
                                <span class="text-xs text-[#738078]">{{ $p->created_at?->format('d M Y H:i') }} · {{ $p->metode ?? 'Tunai di loket' }}</span>
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-semibold
                                {{ $p->status === 'Selesai' ? 'bg-emerald-100 text-emerald-800' : ($p->status === 'Disetujui' ? 'bg-blue-100 text-blue-800' : ($p->status === 'Ditolak' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800')) }}">
                                {{ $p->status }}
                            </span>
                        </div>
                        @if ($p->status === 'Disetujui' && $p->kode_verifikasi)
                            <div class="mt-3 rounded-xl border border-[#dce9dd] bg-white p-4">
                                <span class="text-xs text-[#738078]">Kode Verifikasi Serah Terima Anda</span>
                                <strong class="mt-1 block font-mono text-2xl tracking-[0.25em] text-[#087a59]">{{ $p->kode_verifikasi }}</strong>
                                <p class="mt-1 text-xs text-[#738078]">Tunjukkan kode ini kepada Bendahara saat menerima dana agar status berubah menjadi Selesai.</p>
                            </div>
                        @elseif ($p->status === 'Ditolak' && $p->alasan_penolakan)
                            <p class="mt-2 text-xs text-red-700">Alasan penolakan: {{ $p->alasan_penolakan }}</p>
                        @endif
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-[#738078]">Belum tersedia riwayat pengajuan pencairan.</p>
                @endforelse
            </div>
        </section>
    </div>

@elseif ($page === 'profil')
    <section>
        <p class="text-sm font-semibold text-[#168262]">Nasabah</p>
        <h1 class="mt-1 text-3xl font-semibold">Profil Saya</h1>
        <p class="mt-2 text-sm text-[#738078]">Informasi keanggotaan dan nomor rekening BSS UINSA Anda.</p>
    </section>
    <form method="POST" action="/portal/nasabah/profil" class="grid gap-4 rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:grid-cols-2 sm:p-7">
        @csrf
        <label class="text-sm font-medium">Nama lengkap
            <input name="nama_lengkap" required value="{{ $currentUser->nama_lengkap }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal">
        </label>
        <label class="text-sm font-medium">Email (identitas login)
            <input disabled value="{{ $currentUser->email }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-[#f5f7f4] px-4 py-3 font-normal text-[#738078]">
        </label>
        <label class="text-sm font-medium">Nomor HP
            <input name="no_hp" required value="{{ $nasabah->no_hp }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal">
        </label>
        <label class="text-sm font-medium">Nomor rekening
            <input disabled value="{{ $nasabah->no_rekening }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-[#f5f7f4] px-4 py-3 font-mono font-semibold text-[#087a59]">
        </label>
        <label class="text-sm font-medium">NIM / NIP / Identitas
            <input disabled value="{{ $nasabah->nim_nip_identitas ?? '-' }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-[#f5f7f4] px-4 py-3 font-normal text-[#738078]">
        </label>
        <label class="text-sm font-medium">Kategori &amp; Status
            <input disabled value="{{ $nasabah->kategori ?? 'Mahasiswa' }} · {{ $currentUser->status_akun }}" class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-[#f5f7f4] px-4 py-3 font-normal text-[#738078]">
        </label>
        <label class="text-sm font-medium sm:col-span-2">Alamat
            <textarea name="alamat" rows="2" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal">{{ $nasabah->alamat }}</textarea>
        </label>
        <div class="sm:col-span-2">
            <button type="submit" class="rounded-xl bg-[#087a59] px-5 py-3 font-semibold text-white hover:bg-[#066849]">Simpan Perubahan</button>
        </div>
    </form>
@endif

