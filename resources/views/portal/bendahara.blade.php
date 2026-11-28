@if ($page === 'dashboard')
    <section>
        <p class="text-sm font-semibold text-[#168262]">Bendahara</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight sm:text-4xl">Dashboard Bendahara</h1>
        <p class="mt-2 text-sm text-[#738078]">Verifikasi pendaftaran, proses pencairan, pantau periode, serta kelola Kas BSS terpisah dari Dana Tabungan Nasabah.</p>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-xs font-semibold text-[#718078]">Pendaftaran Menunggu</span>
            <strong class="mt-2 block text-2xl">{{ $pendaftaranMenungguCount }}</strong>
            <a href="/portal/bendahara/pendaftaran" class="mt-1 block text-xs font-semibold text-[#087a59]">Periksa →</a>
        </article>
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-xs font-semibold text-[#718078]">Periode Berjalan</span>
            <strong class="mt-2 block text-2xl">{{ number_format((float) ($periodeBerjalan?->total_berat_kg ?? 0), 1, ',', '.') }} kg</strong>
            <span class="mt-1 block text-xs text-[#89948d]">{{ $periodeBerjalan?->kode_periode ?? '-' }}</span>
        </article>
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-xs font-semibold text-[#718078]">Pencairan Diajukan</span>
            <strong class="mt-2 block text-2xl">{{ $pencairanMenungguCount }}</strong>
            <a href="/portal/bendahara/pencairan" class="mt-1 block text-xs font-semibold text-[#087a59]">Proses →</a>
        </article>
        <article class="rounded-2xl border border-amber-200 bg-amber-50/40 p-5 shadow-sm">
            <span class="text-xs font-semibold text-amber-800">Saldo Kas BSS</span>
            <strong class="mt-2 block text-xl text-amber-950">Rp {{ number_format($saldoKas, 2, ',', '.') }}</strong>
            <span class="mt-1 block text-xs text-amber-700">Terpisah dari dana nasabah</span>
        </article>
        <article class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-5 shadow-sm">
            <span class="text-xs font-semibold text-[#087a59]">Dana Tabungan Nasabah</span>
            <strong class="mt-2 block text-xl text-[#087a59]">Rp {{ number_format($totalDanaTabungan, 2, ',', '.') }}</strong>
            <a href="/portal/bendahara/buku-tabungan" class="mt-1 block text-xs font-semibold text-[#087a59]">Pantau rincian →</a>
        </article>
    </section>

    <section class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Pendaftaran Menunggu Verifikasi</h2>
                <a href="/portal/bendahara/pendaftaran" class="text-sm font-semibold text-[#087a59]">Lihat semua →</a>
            </div>
            <div class="mt-4 divide-y divide-[#edf0eb]">
                @forelse ($recentPendaftarans as $pd)
                    <div class="flex items-center justify-between py-3">
                        <div>
                            <strong class="text-sm">{{ $pd->nama_lengkap }}</strong>
                            <span class="block text-xs text-[#738078]">{{ $pd->email }} · {{ $pd->kategori }} · {{ $pd->metode_pembayaran }}</span>
                        </div>
                        <a href="/portal/bendahara/pendaftaran" class="rounded-lg bg-[#e8f3e9] px-3 py-1.5 text-xs font-semibold text-[#087a59]">Verifikasi</a>
                    </div>
                @empty
                    <p class="py-4 text-sm text-[#738078]">Tidak ada pendaftaran menunggu.</p>
                @endforelse
            </div>
        </div>
        <div class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Antrean Pencairan Saldo</h2>
                <a href="/portal/bendahara/pencairan" class="text-sm font-semibold text-[#087a59]">Buka Pencairan →</a>
            </div>
            <div class="mt-4 divide-y divide-[#edf0eb]">
                @forelse ($recentPencairans as $pc)
                    <div class="flex items-center justify-between py-3">
                        <div>
                            <strong class="text-sm">{{ $pc->kode_pengajuan ?? "PC-{$pc->id}" }} · {{ $pc->nasabah?->user?->nama_lengkap }}</strong>
                            <span class="block text-xs text-[#738078]">Rp {{ number_format((float) $pc->nominal, 2, ',', '.') }} · {{ $pc->metode }}</span>
                        </div>
                        <span class="rounded-full bg-[#edf6ee] px-3 py-1 text-xs font-semibold text-[#28704f]">{{ $pc->status }}</span>
                    </div>
                @empty
                    <p class="py-4 text-sm text-[#738078]">Tidak ada antrean pencairan.</p>
                @endforelse
            </div>
        </div>
    </section>

@elseif ($page === 'pendaftaran')
    {{-- UC-01 / FR-02, FR-03, FR-04 --}}
    <section>
        <p class="text-sm font-semibold text-[#168262]">Bendahara</p>
        <h1 class="mt-1 text-3xl font-semibold">Verifikasi Pendaftaran Nasabah</h1>
        <p class="mt-2 text-sm text-[#738078]">Klik tombol <strong>Verifikasi</strong> pada kolom Tindakan untuk memeriksa detail formulir dan bukti pembayaran Rp10.000.</p>
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
        <form method="GET" action="/portal/bendahara/pendaftaran" class="flex flex-wrap justify-between gap-3 border-b border-[#edf0eb] p-4">
            <input name="q" value="{{ $q }}" placeholder="Cari nama, email, atau NIM/NIP..." class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm sm:w-80">
            <div class="flex gap-2">
                <select name="status" class="rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                    <option value="">Semua status</option>
                    @foreach (['Menunggu Verifikasi', 'Aktif', 'Ditolak'] as $st)
                        <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Filter</button>
            </div>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] text-left text-sm">
                <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Tanggal</th>
                        <th class="px-4 py-3 font-semibold">Nama Lengkap</th>
                        <th class="px-4 py-3 font-semibold">Email / HP</th>
                        <th class="px-4 py-3 font-semibold">Kategori</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf0eb]">
                    @forelse ($pendaftarans as $pd)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $pd->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 font-medium">{{ $pd->nama_lengkap }} <span class="block text-xs text-[#738078]">ID: {{ $pd->nim_nip_identitas ?? '-' }}</span></td>
                            <td class="px-4 py-3 text-xs">{{ $pd->email }} <span class="block text-[#738078]">{{ $pd->no_hp }}</span></td>
                            <td class="px-4 py-3">{{ $pd->kategori ?? 'Mahasiswa' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold
                                    {{ $pd->status_pendaftaran === 'Aktif' ? 'bg-emerald-100 text-emerald-800' : ($pd->status_pendaftaran === 'Ditolak' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ $pd->status_pendaftaran }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <button type="button" onclick="openPendaftaranModal({{ json_encode([
                                    'id' => $pd->id,
                                    'nama' => $pd->nama_lengkap,
                                    'email' => $pd->email,
                                    'no_hp' => $pd->no_hp,
                                    'nim' => $pd->nim_nip_identitas,
                                    'kategori' => $pd->kategori ?? 'Mahasiswa',
                                    'alamat' => $pd->alamat,
                                    'metode' => $pd->metode_pembayaran ?? 'Transfer',
                                    'bukti' => $pd->bukti_bayar_path ? asset('storage/' . $pd->bukti_bayar_path) : null,
                                    'status' => $pd->status_pendaftaran,
                                    'alasan' => $pd->alasan_penolakan,
                                ]) }})" class="rounded-lg {{ $pd->status_pendaftaran === 'Menunggu Verifikasi' ? 'bg-[#087a59] text-white' : 'border border-[#dce4dc] text-[#37614e]' }} px-3 py-1.5 text-xs font-semibold">
                                    {{ $pd->status_pendaftaran === 'Menunggu Verifikasi' ? 'Verifikasi' : 'Detail' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-[#738078]">Belum tersedia data pendaftaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div id="modalPendaftaran" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 p-4">
        <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-3xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Detail Pendaftaran: <span id="pdNama"></span></h2>
                <button type="button" onclick="document.getElementById('modalPendaftaran').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
            </div>
            <dl class="mt-4 grid grid-cols-2 gap-3 rounded-2xl bg-[#f7f9f6] p-4 text-xs">
                <div><dt class="text-[#738078]">Email</dt><dd id="pdEmail" class="font-semibold"></dd></div>
                <div><dt class="text-[#738078]">No. HP</dt><dd id="pdHp" class="font-semibold"></dd></div>
                <div><dt class="text-[#738078]">NIM/NIP/Identitas</dt><dd id="pdNim" class="font-semibold"></dd></div>
                <div><dt class="text-[#738078]">Kategori</dt><dd id="pdKategori" class="font-semibold"></dd></div>
                <div class="col-span-2"><dt class="text-[#738078]">Alamat</dt><dd id="pdAlamat" class="font-semibold"></dd></div>
                <div><dt class="text-[#738078]">Metode</dt><dd id="pdMetode" class="font-semibold"></dd></div>
                <div><dt class="text-[#738078]">Status</dt><dd id="pdStatus" class="font-semibold"></dd></div>
            </dl>
            <div id="pdBuktiBox" class="mt-4 rounded-xl border border-[#e3e9e2] p-3 text-xs"></div>

            <div id="pdActions" class="mt-5 space-y-3">
                <form id="formVerifyPd" method="POST" action="">
                    @csrf
                    <button type="submit" class="w-full rounded-xl bg-[#087a59] py-3 text-sm font-semibold text-white hover:bg-[#066849]">Verifikasi &amp; Aktifkan Akun</button>
                </form>
                <form id="formRejectPd" method="POST" action="" class="space-y-2 border-t border-[#edf0eb] pt-3">
                    @csrf
                    <input name="alasan" placeholder="Alasan penolakan (opsional jika bukti tidak valid)..." class="w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-xs">
                    <button type="submit" class="w-full rounded-xl border border-red-200 py-2.5 text-xs font-semibold text-red-700 hover:bg-red-50">Tolak Pendaftaran</button>
                </form>
            </div>
        </div>
    </div>
    <script>
        function openPendaftaranModal(d) {
            document.getElementById('pdNama').textContent = d.nama;
            document.getElementById('pdEmail').textContent = d.email;
            document.getElementById('pdHp').textContent = d.no_hp;
            document.getElementById('pdNim').textContent = d.nim || '-';
            document.getElementById('pdKategori').textContent = d.kategori;
            document.getElementById('pdAlamat').textContent = d.alamat || '-';
            document.getElementById('pdMetode').textContent = d.metode;
            document.getElementById('pdStatus').textContent = d.status + (d.alasan ? ' (' + d.alasan + ')' : '');
            const buktiBox = document.getElementById('pdBuktiBox');
            if (d.bukti) {
                buktiBox.innerHTML = '<strong>Bukti Pembayaran:</strong> <a href="' + d.bukti + '" target="_blank" class="ml-1 font-semibold text-[#087a59] underline">Buka berkas bukti bayar ↗</a>';
            } else {
                buktiBox.innerHTML = '<span class="text-[#738078]">Tidak ada berkas bukti bayar terlampir.</span>';
            }
            document.getElementById('formVerifyPd').action = '/pendaftaran/' + d.id + '/verifikasi';
            document.getElementById('formRejectPd').action = '/pendaftaran/' + d.id + '/tolak';
            document.getElementById('pdActions').classList.toggle('hidden', d.status !== 'Menunggu Verifikasi');
            document.getElementById('modalPendaftaran').classList.remove('hidden');
        }
    </script>

@elseif ($page === 'periode')
    {{-- UC-04 / FR-11: Pemantauan Periode Pengepulan & Input Nota Penjualan --}}
    <section>
        <p class="text-sm font-semibold text-[#168262]">Bendahara</p>
        <h1 class="mt-1 text-3xl font-semibold">Periode Pengepulan</h1>
        <p class="mt-2 text-sm text-[#738078]">Periode terbentuk <strong>otomatis</strong> saat akumulasi berat setoran valid mencapai ≥ 1.000 kg (±1 ton) tanpa pembentukan manual. Bendahara memeriksa data dan menginput nota penjualan untuk periode terbentuk sebelum disahkan Ketua BSS.</p>
    </section>

    <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-semibold">Akumulasi Periode Berjalan: {{ $periodeBerjalan?->kode_periode ?? 'Menunggu Setoran' }}</h2>
                <p class="text-xs text-[#738078]">Terbentuk otomatis pada ≥ 1.000,000 kg tanpa memecah nota pemicu.</p>
            </div>
            <strong class="text-lg text-[#087a59]">{{ number_format((float) ($periodeBerjalan?->total_berat_kg ?? 0), 3, ',', '.') }} / 1.000,000 kg</strong>
        </div>
        @php($pct = $periodeBerjalan ? min(100, round(((float) $periodeBerjalan->total_berat_kg / 1000) * 100, 1)) : 0)
        <div class="mt-3 h-3 w-full overflow-hidden rounded-full bg-[#eef2ec]">
            <div class="h-full rounded-full bg-[#087a59]" style="width: {{ $pct }}%"></div>
        </div>
    </section>

    <section class="space-y-4">
        @forelse ($periodes as $per)
            <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <strong class="text-lg">{{ $per->kode_periode }}</strong>
                        <span class="ml-2 rounded-full px-3 py-1 text-xs font-semibold
                            {{ $per->status === 'Final' ? 'bg-emerald-100 text-emerald-800' : ($per->status === 'Berjalan' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800') }}">
                            {{ $per->status }}
                        </span>
                        <p class="mt-1 text-xs text-[#738078]">
                            Mulai: {{ $per->tanggal_mulai?->format('d M Y') }}
                            @if ($per->tanggal_terbentuk) · Terbentuk: {{ $per->tanggal_terbentuk->format('d M Y H:i') }} @endif
                            @if ($per->tanggal_final) · Final: {{ $per->tanggal_final->format('d M Y H:i') }} ({{ $per->difinalisasiOleh?->nama_lengkap }}) @endif
                        </p>
                    </div>
                    <div class="text-right text-sm">
                        <strong class="block">{{ number_format((float) $per->total_berat_kg, 3, ',', '.') }} kg</strong>
                        <span class="text-xs text-[#738078]">{{ $per->setorans->where('status', '!=', 'Void')->count() }} setoran valid</span>
                    </div>
                </div>

                @if ($per->tarifSandis->isNotEmpty())
                    <div class="mt-4 overflow-x-auto rounded-xl border border-[#edf0eb]">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#f7f9f6] uppercase text-[#78857d]">
                                <tr>
                                    <th class="px-3 py-2">Sandi</th>
                                    <th class="px-3 py-2">Total Berat</th>
                                    <th class="px-3 py-2">Harga Acuan</th>
                                    <th class="px-3 py-2">Tarif Margin/kg</th>
                                    <th class="px-3 py-2">Harga Fix/kg</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#edf0eb]">
                                @foreach ($per->tarifSandis as $ts)
                                    <tr>
                                        <td class="px-3 py-2 font-semibold">{{ $ts->sandi?->kode }} — {{ $ts->sandi?->jenis }}</td>
                                        <td class="px-3 py-2">{{ number_format((float) $ts->total_berat_sandi_kg, 3, ',', '.') }} kg</td>
                                        <td class="px-3 py-2">Rp {{ number_format((float) $ts->harga_acuan_periode, 2, ',', '.') }}</td>
                                        <td class="px-3 py-2">{{ $ts->tarif_margin_per_kg !== null ? 'Rp ' . number_format((float) $ts->tarif_margin_per_kg, 2, ',', '.') : 'NULL (Belum diisi Ketua)' }}</td>
                                        <td class="px-3 py-2">{{ $ts->harga_fix_per_kg !== null ? 'Rp ' . number_format((float) $ts->harga_fix_per_kg, 2, ',', '.') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if (in_array($per->status, ['Terbentuk', 'Diajukan'], true))
                    <form method="POST" action="/periode/{{ $per->id }}/nota" enctype="multipart/form-data" class="mt-4 grid gap-3 rounded-xl bg-[#f7f9f6] p-4 sm:grid-cols-4">
                        @csrf
                        <label class="text-xs font-medium">Total Nota Penjualan (Rp)
                            <input type="number" step="0.01" min="0" name="total_nota" required value="{{ $per->total_nota }}" class="mt-1 w-full rounded-lg border border-[#dce4dc] bg-white px-3 py-2">
                        </label>
                        <label class="text-xs font-medium">Selisih Timbang Pengepul (kg)
                            <input type="number" step="0.001" name="total_selisih_kg" value="{{ $per->total_selisih_kg }}" class="mt-1 w-full rounded-lg border border-[#dce4dc] bg-white px-3 py-2">
                        </label>
                        <label class="text-xs font-medium">Bukti Nota (JPG/PNG/PDF)
                            <input type="file" name="bukti_nota" accept=".jpg,.jpeg,.png,.pdf" class="mt-1 block w-full rounded-lg border border-[#dce4dc] bg-white px-2 py-1.5 text-xs">
                        </label>
                        <div class="flex items-end">
                            <button type="submit" class="w-full rounded-lg bg-[#087a59] py-2 text-xs font-semibold text-white">Simpan Data Nota</button>
                        </div>
                    </form>
                @elseif ($per->total_nota !== null)
                    <p class="mt-3 text-xs text-[#53645b]">
                        Nota Penjualan: <strong>Rp {{ number_format((float) $per->total_nota, 2, ',', '.') }}</strong>
                        @if ($per->bukti_nota_path) · <a href="{{ asset('storage/' . $per->bukti_nota_path) }}" target="_blank" class="font-semibold text-[#087a59] underline">Lihat Bukti Nota ↗</a> @endif
                    </p>
                @endif
            </article>
        @empty
            <div class="rounded-2xl border border-[#e3e9e2] bg-white p-8 text-center text-sm text-[#738078]">Belum tersedia periode pengepulan.</div>
        @endforelse
    </section>

@elseif ($page === 'pencairan')
    {{-- UC-05 / FR-17, FR-18, FR-19: Proses Pengajuan & Halaman Serah Terima --}}
    <section>
        <p class="text-sm font-semibold text-[#168262]">Bendahara</p>
        <h1 class="mt-1 text-3xl font-semibold">Pengajuan &amp; Serah Terima Pencairan</h1>
        <p class="mt-2 text-sm text-[#738078]">Setujui atau tolak pengajuan dengan alasan wajib, lalu verifikasi kode serah terima untuk menyelesaikan pencairan tanpa memengaruhi Kas BSS.</p>
    </section>

    {{-- Halaman Serah Terima (FR-18 & FR-19) --}}
    <section class="rounded-2xl border border-[#dce9dd] bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold">Serah Terima Tunai (Verifikasi Kode Nasabah)</h2>
        <p class="mt-1 text-xs text-[#738078]">Masukkan kode verifikasi 6 digit dari nasabah. Identitas &amp; nominal hanya ditampilkan jika kode valid dan berstatus <strong>Disetujui</strong>.</p>
        <div class="mt-4 flex flex-wrap gap-3">
            <input id="inputKodeSerah" type="text" maxlength="12" placeholder="Masukkan 6 digit kode verifikasi..." class="rounded-xl border border-[#dce4dc] px-4 py-2.5 font-mono text-sm tracking-widest sm:w-72">
            <button type="button" onclick="cekKodeSerah()" class="rounded-xl bg-[#087a59] px-5 py-2.5 text-sm font-semibold text-white">Cek Kode</button>
        </div>
        <div id="hasilCekKode" class="mt-4 hidden"></div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
        <form method="GET" action="/portal/bendahara/pencairan" class="flex flex-wrap justify-between gap-3 border-b border-[#edf0eb] p-4">
            <input name="q" value="{{ $q }}" placeholder="Cari kode pengajuan atau nama nasabah..." class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm sm:w-80">
            <div class="flex gap-2">
                <select name="status" class="rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                    <option value="">Semua status</option>
                    @foreach (['Diajukan', 'Disetujui', 'Ditolak', 'Selesai'] as $st)
                        <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Filter</button>
            </div>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] text-left text-sm">
                <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Kode</th>
                        <th class="px-4 py-3 font-semibold">Nasabah</th>
                        <th class="px-4 py-3 font-semibold">Nominal</th>
                        <th class="px-4 py-3 font-semibold">Metode</th>
                        <th class="px-4 py-3 font-semibold">Tanggal</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf0eb]">
                    @forelse ($pencairans as $p)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs font-semibold">{{ $p->kode_pengajuan ?? "PC-{$p->id}" }}</td>
                            <td class="px-4 py-3 font-medium">{{ $p->nasabah?->user?->nama_lengkap }} <span class="block text-xs text-[#738078]">{{ $p->nasabah?->no_rekening }}</span></td>
                            <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $p->nominal, 2, ',', '.') }}</td>
                            <td class="px-4 py-3">{{ $p->metode ?? 'Tunai di loket' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $p->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold
                                    {{ $p->status === 'Selesai' ? 'bg-emerald-100 text-emerald-800' : ($p->status === 'Disetujui' ? 'bg-blue-100 text-blue-800' : ($p->status === 'Ditolak' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800')) }}">
                                    {{ $p->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($p->status === 'Diajukan')
                                    <div class="flex gap-2">
                                        <form method="POST" action="/pencairan/{{ $p->id }}/setujui">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-[#087a59] px-3 py-1.5 text-xs font-semibold text-white">Setujui</button>
                                        </form>
                                        <button type="button" onclick="openTolakPencairan({{ $p->id }}, @js($p->kode_pengajuan ?? 'PC-'.$p->id))" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700">Tolak</button>
                                    </div>
                                @elseif ($p->status === 'Disetujui')
                                    <span class="text-xs text-blue-700">Menunggu kode verifikasi nasabah</span>
                                @elseif ($p->status === 'Ditolak')
                                    <span class="text-xs text-red-700">{{ $p->alasan_penolakan }}</span>
                                @else
                                    <span class="text-xs text-[#738078]">Selesai {{ $p->selesai_at?->format('d M Y') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-[#738078]">Belum tersedia pengajuan pencairan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div id="modalTolakPencairan" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 p-4">
        <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl">
            <h2 class="text-lg font-semibold">Tolak Pengajuan <span id="tolakKodeLabel"></span></h2>
            <form id="formTolakPencairan" method="POST" action="" class="mt-4 space-y-4">
                @csrf
                <label class="block text-sm font-medium">Alasan penolakan (wajib)
                    <textarea name="alasan" required minlength="3" rows="3" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></textarea>
                </label>
                <div class="flex gap-2">
                    <button type="button" onclick="document.getElementById('modalTolakPencairan').classList.add('hidden')" class="flex-1 rounded-xl border border-[#dce4dc] py-2.5 text-sm font-semibold">Batal</button>
                    <button type="submit" class="flex-1 rounded-xl bg-red-600 py-2.5 text-sm font-semibold text-white">Tolak Pengajuan</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        function openTolakPencairan(id, kode) {
            document.getElementById('formTolakPencairan').action = '/pencairan/' + id + '/tolak';
            document.getElementById('tolakKodeLabel').textContent = kode;
            document.getElementById('modalTolakPencairan').classList.remove('hidden');
        }
        async function cekKodeSerah() {
            const kode = document.getElementById('inputKodeSerah').value.trim();
            const box = document.getElementById('hasilCekKode');
            box.classList.remove('hidden');
            if (!kode) {
                box.innerHTML = '<div class="rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-800">Masukkan kode verifikasi terlebih dahulu.</div>';
                return;
            }
            const res = await fetch('/pencairan/cek-kode', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ kode_verifikasi: kode })
            });
            const json = await res.json();
            if (!res.ok || !json.valid) {
                box.innerHTML = '<div class="rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-800">' + (json.message || 'Kode tidak valid.') + '</div>';
                return;
            }
            const d = json.data;
            const nom = Number(d.nominal).toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            box.innerHTML = `
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm">
                    <p class="font-semibold text-[#087a59]">Kode Valid (${d.kode})</p>
                    <p class="mt-1">Nasabah: <strong>${d.nama_nasabah}</strong> (${d.no_rekening})</p>
                    <p>Nominal disetujui: <strong>Rp ${nom}</strong> (${d.metode})</p>
                    <form method="POST" action="/pencairan/serah-terima" class="mt-3">
                        <input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]').content}">
                        <input type="hidden" name="kode_verifikasi" value="${kode}">
                        <button type="submit" class="rounded-xl bg-[#087a59] px-5 py-2.5 text-xs font-semibold text-white">Konfirmasi Penyerahan Tunai &amp; Selesaikan</button>
                    </form>
                </div>
            `;
        }
    </script>

@elseif ($page === 'buku-tabungan')
    {{-- UC-14 / FR-36, FR-37: Memantau Dana Tabungan Nasabah (Read-Only Terpisah dari Kas BSS) --}}
    <section>
        <p class="text-sm font-semibold text-[#168262]">Bendahara</p>
        <h1 class="mt-1 text-3xl font-semibold">Pemantauan Dana Tabungan Nasabah</h1>
        <p class="mt-2 text-sm text-[#738078]">Pantau total Dana Tabungan Nasabah secara terpisah dari Kas BSS, rincian Saldo Fix setiap nasabah, dan riwayat mutasi dana (mode pantau).</p>
    </section>

    <section class="grid gap-4 sm:grid-cols-2">
        <article class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-5">
            <span class="text-xs font-semibold uppercase text-[#087a59]">Total Dana Tabungan Nasabah</span>
            <strong class="mt-2 block text-3xl text-[#087a59]">Rp {{ number_format($totalDanaTabungan, 2, ',', '.') }}</strong>
            <span class="mt-1 block text-xs text-[#53645b]">Akumulasi Saldo Fix seluruh nasabah</span>
        </article>
        <article class="rounded-2xl border border-amber-200 bg-amber-50/50 p-5">
            <span class="text-xs font-semibold uppercase text-amber-800">Posisi Kas BSS (Terpisah)</span>
            <strong class="mt-2 block text-3xl text-amber-900">Rp {{ number_format($saldoKas, 2, ',', '.') }}</strong>
            <span class="mt-1 block text-xs text-amber-700">Tidak tercampur dengan dana tabungan nasabah</span>
        </article>
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.15fr_0.85fr]">
        <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
            <form method="GET" action="/portal/bendahara/buku-tabungan" class="flex gap-2 border-b border-[#edf0eb] p-4">
                <input name="q" value="{{ $q }}" placeholder="Cari nama atau no. rekening..." class="flex-1 rounded-xl border border-[#dce4dc] px-4 py-2 text-sm">
                <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Cari</button>
            </form>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#f7f9f6] text-xs uppercase text-[#78857d]">
                        <tr>
                            <th class="px-4 py-3">No. Rekening</th>
                            <th class="px-4 py-3">Nasabah</th>
                            <th class="px-4 py-3">Saldo Fix</th>
                            <th class="px-4 py-3">Tersedia</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf0eb]">
                        @forelse ($nasabahs as $n)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs">{{ $n->no_rekening }}</td>
                                <td class="px-4 py-3 font-medium">{{ $n->user?->nama_lengkap }} <span class="block text-xs text-[#738078]">{{ $n->user?->status_akun }}</span></td>
                                <td class="px-4 py-3">Rp {{ number_format((float) ($n->bukuTabungan?->saldo_fix_total ?? 0), 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-[#087a59]">Rp {{ number_format((float) ($n->bukuTabungan?->saldo_tersedia ?? 0), 2, ',', '.') }}</td>
                                <td class="px-4 py-3">
                                    <a href="/portal/bendahara/buku-tabungan?nasabah_id={{ $n->id }}" class="text-xs font-semibold text-[#087a59] hover:underline">Lihat Rincian</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-[#738078]">Data nasabah belum tersedia.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">
                @if ($selectedNasabah)
                    Mutasi: {{ $selectedNasabah->user?->nama_lengkap }} ({{ $selectedNasabah->no_rekening }})
                @else
                    Riwayat Mutasi Dana Tabungan Terbaru
                @endif
            </h2>
            @if ($selectedNasabah)
                <p class="mt-1 text-xs text-[#087a59]">Saldo Fix: Rp {{ number_format((float) ($selectedNasabah->bukuTabungan?->saldo_fix_total ?? 0), 2, ',', '.') }} · Tersedia: Rp {{ number_format((float) ($selectedNasabah->bukuTabungan?->saldo_tersedia ?? 0), 2, ',', '.') }}</p>
            @endif
            <div class="mt-4 divide-y divide-[#edf0eb]">
                @forelse ($riwayatDana as $rd)
                    <div class="py-3 text-xs">
                        <div class="flex justify-between font-semibold">
                            <span>{{ $rd->nasabah?->user?->nama_lengkap }} · {{ $rd->jenis }}</span>
                            <span class="{{ $rd->jenis === 'Debet' ? 'text-red-700' : 'text-[#087a59]' }}">
                                {{ $rd->jenis === 'Debet' ? '-' : '+' }}Rp {{ number_format(abs((float) $rd->nominal), 2, ',', '.') }}
                            </span>
                        </div>
                        <p class="mt-1 text-[#738078]">{{ $rd->keterangan }} · {{ $rd->created_at?->format('d M Y H:i') }}</p>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-[#738078]">Belum tersedia riwayat mutasi dana tabungan.</p>
                @endforelse
            </div>
        </section>
    </div>

@elseif ($page === 'kas')
    {{-- UC-07 / FR-22, FR-23, FR-24: Mengelola Kas BSS --}}
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-[#168262]">Bendahara</p>
            <h1 class="mt-1 text-3xl font-semibold">Kas BSS</h1>
            <p class="mt-2 text-sm text-[#738078]">Kelola pemasukan (margin, donasi, pendapatan lainnya) dan pengeluaran operasional organisasi secara terpisah dari Dana Tabungan Nasabah.</p>
        </div>
        <button type="button" onclick="document.getElementById('modalTambahKas').classList.remove('hidden')" class="rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white">+ Tambah Transaksi Kas</button>
    </section>

    <section class="grid gap-4 sm:grid-cols-3">
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5"><span class="text-sm text-[#738078]">Saldo Kas BSS</span><strong class="mt-2 block text-2xl">Rp {{ number_format($saldoKas, 2, ',', '.') }}</strong></article>
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5"><span class="text-sm text-[#738078]">Total Pemasukan</span><strong class="mt-2 block text-2xl text-[#087a59]">Rp {{ number_format($totalPemasukan, 2, ',', '.') }}</strong></article>
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5"><span class="text-sm text-[#738078]">Total Pengeluaran</span><strong class="mt-2 block text-2xl text-red-700">Rp {{ number_format($totalPengeluaran, 2, ',', '.') }}</strong></article>
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
        <form method="GET" action="/portal/bendahara/kas" class="flex gap-2 border-b border-[#edf0eb] p-4">
            <input name="q" value="{{ $q }}" placeholder="Cari keterangan atau kategori kas..." class="w-full max-w-sm rounded-xl border border-[#dce4dc] px-4 py-2 text-sm">
            <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Cari</button>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead class="bg-[#f7f9f6] text-xs uppercase text-[#78857d]">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Arus</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Keterangan</th>
                        <th class="px-4 py-3">Nominal</th>
                        <th class="px-4 py-3">Saldo Berjalan</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf0eb]">
                    @forelse ($kasList as $k)
                        <tr>
                            <td class="px-4 py-3">{{ $k->tanggal_transaksi?->format('d M Y') }}</td>
                            <td class="px-4 py-3 font-semibold {{ $k->jenis_arus === 'Pemasukan' ? 'text-[#087a59]' : 'text-red-700' }}">{{ $k->jenis_arus }}</td>
                            <td class="px-4 py-3">{{ $k->kategori_kas }}</td>
                            <td class="px-4 py-3">{{ $k->keterangan }}</td>
                            <td class="px-4 py-3">Rp {{ number_format((float) $k->nominal, 2, ',', '.') }}</td>
                            <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $k->saldo_berjalan, 2, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                @if ($k->is_locked)
                                    <button type="button" onclick="openAdjKasModal({{ $k->id }}, @js($k->keterangan))" class="rounded-lg border border-amber-300 px-2.5 py-1 text-xs font-semibold text-amber-800 hover:bg-amber-50">Penyesuaian Beraudit</button>
                                @else
                                    <div class="flex gap-2">
                                        <button type="button" onclick="openEditKasModal({{ $k->id }}, @js($k->tanggal_transaksi?->format('Y-m-d')), @js($k->jenis_arus), @js($k->kategori_kas), @js($k->keterangan), {{ (float) $k->nominal }})" class="rounded-lg border border-[#dce4dc] px-2.5 py-1 text-xs font-semibold text-[#37614e]">Edit</button>
                                        <form method="POST" action="/kas/{{ $k->id }}" onsubmit="return confirm('Hapus transaksi kas manual ini? Perubahan akan tercatat di Audit Log.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-semibold text-red-700">Hapus</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-[#738078]">Belum tersedia transaksi Kas BSS.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Modal Tambah Kas --}}
    <div id="modalTambahKas" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 p-4">
        <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Tambah Transaksi Kas BSS</h2>
                <button type="button" onclick="document.getElementById('modalTambahKas').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
            </div>
            <form method="POST" action="/kas/simpan" class="mt-4 space-y-3">
                @csrf
                <label class="block text-sm font-medium">Tanggal
                    <input type="date" name="tanggal_transaksi" required value="{{ date('Y-m-d') }}" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm">
                </label>
                <label class="block text-sm font-medium">Jenis Arus
                    <select name="jenis_arus" required class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                        <option value="Pemasukan">Pemasukan</option>
                        <option value="Pengeluaran">Pengeluaran</option>
                    </select>
                </label>
                <label class="block text-sm font-medium">Kategori Kas
                    <select name="kategori_kas" required class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                        <option value="Donasi">Donasi</option>
                        <option value="Operasional">Operasional</option>
                        <option value="Pendapatan Lainnya">Pendapatan Lainnya</option>
                        <option value="Biaya Pendaftaran">Biaya Pendaftaran</option>
                    </select>
                </label>
                <label class="block text-sm font-medium">Keterangan
                    <input name="keterangan" required placeholder="Mis. Donasi / Pembelian karung..." class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm">
                </label>
                <label class="block text-sm font-medium">Nominal (Rp)
                    <input type="number" step="0.01" min="1" name="nominal" required class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm">
                </label>
                <button type="submit" class="w-full rounded-xl bg-[#087a59] py-3 text-sm font-semibold text-white">Simpan Transaksi</button>
            </form>
        </div>
    </div>

    {{-- Modal Edit Kas Manual --}}
    <div id="modalEditKas" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 p-4">
        <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Edit Transaksi Kas Manual</h2>
                <button type="button" onclick="document.getElementById('modalEditKas').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
            </div>
            <form id="formEditKas" method="POST" action="" class="mt-4 space-y-3">
                @csrf
                @method('PUT')
                <label class="block text-sm font-medium">Tanggal<input id="editKasTanggal" type="date" name="tanggal_transaksi" required class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <label class="block text-sm font-medium">Jenis Arus
                    <select id="editKasJenis" name="jenis_arus" required class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                        <option value="Pemasukan">Pemasukan</option>
                        <option value="Pengeluaran">Pengeluaran</option>
                    </select>
                </label>
                <label class="block text-sm font-medium">Kategori<input id="editKasKategori" name="kategori_kas" required class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <label class="block text-sm font-medium">Keterangan<input id="editKasKet" name="keterangan" required class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <label class="block text-sm font-medium">Nominal (Rp)<input id="editKasNom" type="number" step="0.01" min="1" name="nominal" required class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <label class="block text-sm font-medium">Alasan Perubahan (wajib untuk Audit Log)<input name="alasan" required minlength="3" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <button type="submit" class="w-full rounded-xl bg-[#087a59] py-3 text-sm font-semibold text-white">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    {{-- Modal Penyesuaian Beraudit Kas Terkunci --}}
    <div id="modalAdjKas" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 p-4">
        <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Penyesuaian Beraudit Kas Terkunci</h2>
                <button type="button" onclick="document.getElementById('modalAdjKas').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
            </div>
            <p id="adjKasInfo" class="mt-1 text-xs text-[#738078]"></p>
            <form id="formAdjKas" method="POST" action="" class="mt-4 space-y-3">
                @csrf
                <label class="block text-sm font-medium">Tanggal<input type="date" name="tanggal_transaksi" required value="{{ date('Y-m-d') }}" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <label class="block text-sm font-medium">Jenis Arus Penyesuaian
                    <select name="jenis_arus" required class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                        <option value="Pemasukan">Pemasukan (Tambah)</option>
                        <option value="Pengeluaran">Pengeluaran (Kurang)</option>
                    </select>
                </label>
                <label class="block text-sm font-medium">Nominal Penyesuaian (Rp)<input type="number" step="0.01" min="1" name="nominal" required class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <label class="block text-sm font-medium">Alasan Penyesuaian (wajib)<textarea name="alasan" required minlength="5" rows="2" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></textarea></label>
                <button type="submit" class="w-full rounded-xl bg-amber-700 py-3 text-sm font-semibold text-white">Catat Penyesuaian Beraudit</button>
            </form>
        </div>
    </div>
    <script>
        function openEditKasModal(id, tgl, jenis, kat, ket, nom) {
            document.getElementById('formEditKas').action = '/kas/' + id;
            document.getElementById('editKasTanggal').value = tgl;
            document.getElementById('editKasJenis').value = jenis;
            document.getElementById('editKasKategori').value = kat;
            document.getElementById('editKasKet').value = ket;
            document.getElementById('editKasNom').value = nom;
            document.getElementById('modalEditKas').classList.remove('hidden');
        }
        function openAdjKasModal(id, ket) {
            document.getElementById('formAdjKas').action = '/kas/' + id + '/penyesuaian';
            document.getElementById('adjKasInfo').textContent = 'Transaksi terkunci: ' + ket;
            document.getElementById('modalAdjKas').classList.remove('hidden');
        }
    </script>
@endif

