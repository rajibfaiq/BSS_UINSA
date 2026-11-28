@if ($page === 'harga-acuan')
    {{-- UC-06 / FR-20 & FR-21: Sandi dan Harga --}}
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-[#168262]">{{ $roleMeta['label'] }}</p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight">Sandi dan Harga</h1>
            <p class="mt-2 max-w-3xl text-sm text-[#738078]">
                Harga acuan bersifat <strong>Estimasi, tidak mengikat</strong> bagi nasabah.
                @if ($roleKey === 'admin')
                    Anda memiliki wewenang Admin untuk menambah, mengubah, atau menonaktifkan sandi tanpa mengubah nilai transaksi historis.
                @else
                    Hanya Admin yang dapat mengubah data master sandi dan harga acuan.
                @endif
            </p>
        </div>
        @if ($roleKey === 'admin')
            <button type="button" onclick="document.getElementById('modalTambahSandi').classList.remove('hidden')" class="rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white hover:bg-[#066849]">+ Tambah Sandi</button>
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
        <form method="GET" action="/portal/{{ $roleKey }}/harga-acuan" class="flex flex-col gap-3 border-b border-[#edf0eb] p-4 sm:flex-row sm:items-center sm:justify-between">
            <input name="q" value="{{ $q }}" placeholder="Cari jenis, kategori, atau kode..." class="rounded-xl border border-[#dce4dc] px-4 py-2.5 text-sm outline-none focus:border-[#087a59] sm:w-80">
            <div class="flex flex-wrap items-center gap-2">
                <select name="kategori" class="rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua kategori</option>
                    @foreach (['Kertas', 'Plastik', 'Logam', 'Kaca', 'Lainnya'] as $kat)
                        <option value="{{ $kat }}" @selected($kategori === $kat)>{{ $kat }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2.5 text-sm font-semibold text-white">Filter</button>
            </div>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] text-left text-sm">
                <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Jenis</th>
                        <th class="px-5 py-4 font-semibold">Kategori</th>
                        <th class="px-5 py-4 font-semibold">Kode</th>
                        <th class="px-5 py-4 font-semibold">Harga</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        @if ($roleKey === 'admin')
                            <th class="px-5 py-4 font-semibold">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf0eb]">
                    @forelse ($sandis as $sandi)
                        <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                            <td class="px-5 py-4 font-medium">{{ $sandi->jenis }}</td>
                            <td class="px-5 py-4">{{ $sandi->kategori }}</td>
                            <td class="px-5 py-4 font-mono font-semibold text-[#087a59]">{{ $sandi->kode }}</td>
                            <td class="px-5 py-4">Rp {{ number_format((float) $sandi->harga_acuan, 2, ',', '.') }}/kg</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $sandi->is_active ? 'bg-[#e7f2e9] text-[#087a59]' : 'bg-gray-100 text-gray-600' }}">
                                    {{ $sandi->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            @if ($roleKey === 'admin')
                                <td class="flex flex-wrap items-center gap-2 px-5 py-4">
                                    <button type="button" onclick="openEditSandi({{ $sandi->id }}, @js($sandi->kode), @js($sandi->jenis), @js($sandi->kategori), {{ (float) $sandi->harga_acuan }}, {{ $sandi->is_active ? 'true' : 'false' }})" class="rounded-lg border border-[#dce4dc] px-3 py-1.5 text-xs font-semibold text-[#37614e] hover:bg-[#f1f5ef]">Edit</button>
                                    <form method="POST" action="/sandi/{{ $sandi->id }}" onsubmit="return confirm('Hapus atau nonaktifkan sandi {{ $sandi->kode }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus/Nonaktifkan</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $roleKey === 'admin' ? 6 : 5 }}" class="px-5 py-8 text-center text-[#738078]">Data tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($roleKey === 'admin')
        {{-- Modal Tambah Sandi --}}
        <div id="modalTambahSandi" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 p-4">
            <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold">Tambah Sandi Sampah</h2>
                    <button type="button" onclick="document.getElementById('modalTambahSandi').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
                </div>
                <form method="POST" action="/sandi/simpan" class="mt-4 space-y-4">
                    @csrf
                    <label class="block text-sm font-medium">Kode Sandi
                        <input name="kode" required maxlength="10" placeholder="Mis. A05" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5">
                    </label>
                    <label class="block text-sm font-medium">Jenis Sampah
                        <input name="jenis" required placeholder="Mis. Koran Bekas" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5">
                    </label>
                    <label class="block text-sm font-medium">Kategori
                        <select name="kategori" required class="mt-1.5 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5">
                            @foreach (['Kertas', 'Plastik', 'Logam', 'Kaca', 'Lainnya'] as $kat)
                                <option value="{{ $kat }}">{{ $kat }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-medium">Harga Acuan per kg (Rp)
                        <input type="number" step="0.01" min="1" name="harga_acuan" required class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5">
                    </label>
                    <button type="submit" class="w-full rounded-xl bg-[#087a59] py-3 font-semibold text-white">Simpan Sandi</button>
                </form>
            </div>
        </div>

        {{-- Modal Edit Sandi --}}
        <div id="modalEditSandi" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 p-4">
            <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold">Edit Sandi <span id="editSandiKode"></span></h2>
                    <button type="button" onclick="document.getElementById('modalEditSandi').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
                </div>
                <form id="formEditSandi" method="POST" action="" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <label class="block text-sm font-medium">Jenis Sampah
                        <input id="editSandiJenis" name="jenis" required class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5">
                    </label>
                    <label class="block text-sm font-medium">Kategori
                        <select id="editSandiKategori" name="kategori" required class="mt-1.5 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5">
                            @foreach (['Kertas', 'Plastik', 'Logam', 'Kaca', 'Lainnya'] as $kat)
                                <option value="{{ $kat }}">{{ $kat }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-medium">Harga Acuan per kg (Rp)
                        <input id="editSandiHarga" type="number" step="0.01" min="1" name="harga_acuan" required class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5">
                    </label>
                    <label class="flex items-center gap-2 text-sm font-medium">
                        <input id="editSandiAktif" type="checkbox" name="is_active" value="1" class="accent-[#087a59]">
                        Status Aktif
                    </label>
                    <button type="submit" class="w-full rounded-xl bg-[#087a59] py-3 font-semibold text-white">Simpan Perubahan</button>
                </form>
            </div>
        </div>
        <script>
            function openEditSandi(id, kode, jenis, kategori, harga, aktif) {
                document.getElementById('formEditSandi').action = '/sandi/' + id;
                document.getElementById('editSandiKode').textContent = kode;
                document.getElementById('editSandiJenis').value = jenis;
                document.getElementById('editSandiKategori').value = kategori;
                document.getElementById('editSandiHarga').value = harga;
                document.getElementById('editSandiAktif').checked = aktif;
                document.getElementById('modalEditSandi').classList.remove('hidden');
            }
        </script>
    @endif

@elseif ($page === 'laporan')
    {{-- UC-08 / FR-25, FR-26, FR-35: Rekap & Laporan Keuangan --}}
    @php($ring = $report['ringkasan'])
    @php($queryParams = http_build_query(['periode_id' => $report['selectedPeriode']?->id, 'kategori' => $report['kategori'], 'sumber_dana' => $report['sumberDana']]))

    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-[#168262]">{{ $roleMeta['label'] }}</p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight">Rekap &amp; Laporan Keuangan</h1>
            <p class="mt-2 text-sm text-[#738078]">Dana Tabungan Nasabah dan Kas BSS disajikan secara terpisah sesuai prinsip syariah.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="/laporan/ekspor-excel?{{ $queryParams }}" class="rounded-xl border border-[#dce4dc] bg-white px-4 py-2.5 text-sm font-semibold text-[#087a59] hover:bg-[#eaf4ed]">Ekspor Excel (.xlsx)</a>
            <a href="/laporan/ekspor-pdf?{{ $queryParams }}" class="rounded-xl bg-[#087a59] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#066849]">Ekspor PDF (.pdf)</a>
        </div>
    </section>

    {{-- Filter Periode, Kategori, Sumber Dana --}}
    <form method="GET" action="/portal/{{ $roleKey }}/laporan" class="flex flex-wrap items-end gap-3 rounded-2xl border border-[#e3e9e2] bg-white p-4">
        <label class="text-sm font-medium">Periode Pengepulan
            <select name="periode_id" class="mt-1 block rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                <option value="">Semua Periode</option>
                @foreach ($report['periodes'] as $per)
                    <option value="{{ $per->id }}" @selected($report['selectedPeriode']?->id === $per->id)>{{ $per->kode_periode }} ({{ $per->status }})</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-medium">Kategori Sampah
            <select name="kategori" class="mt-1 block rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                <option value="">Semua Kategori</option>
                @foreach (['Kertas', 'Plastik', 'Logam', 'Kaca', 'Lainnya'] as $kat)
                    <option value="{{ $kat }}" @selected($report['kategori'] === $kat)>{{ $kat }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-medium">Sumber Dana
            <select name="sumber_dana" class="mt-1 block rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                <option value="">Semua (Terpisah)</option>
                <option value="tabungan" @selected($report['sumberDana'] === 'tabungan')>Dana Tabungan Nasabah</option>
                <option value="kas" @selected($report['sumberDana'] === 'kas')>Kas BSS</option>
            </select>
        </label>
        <button type="submit" class="rounded-xl bg-[#087a59] px-5 py-2.5 text-sm font-semibold text-white">Terapkan Filter</button>
    </form>

    {{-- Ringkasan Keuangan Terpisah --}}
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5">
            <span class="text-xs font-semibold uppercase text-[#738078]">Total Berat Setoran</span>
            <strong class="mt-2 block text-2xl">{{ number_format($ring['total_berat_kg'], 3, ',', '.') }} kg</strong>
            <span class="text-xs text-[#89948d]">Pada filter periode dipilih</span>
        </article>
        <article class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-5">
            <span class="text-xs font-semibold uppercase text-[#087a59]">Total Dana Tabungan Nasabah</span>
            <strong class="mt-2 block text-2xl text-[#087a59]">Rp {{ number_format($ring['total_dana_tabungan'], 2, ',', '.') }}</strong>
            <span class="text-xs text-[#53645b]">Hak nasabah (terpisah dari Kas BSS)</span>
        </article>
        <article class="rounded-2xl border border-amber-200 bg-amber-50/50 p-5">
            <span class="text-xs font-semibold uppercase text-amber-800">Saldo Kas BSS Saat Ini</span>
            <strong class="mt-2 block text-2xl text-amber-900">Rp {{ number_format($ring['saldo_kas_bss'], 2, ',', '.') }}</strong>
            <span class="text-xs text-amber-700">Masuk: Rp {{ number_format($ring['kas_pemasukan'], 2, ',', '.') }} · Keluar: Rp {{ number_format($ring['kas_pengeluaran'], 2, ',', '.') }}</span>
        </article>
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5">
            <span class="text-xs font-semibold uppercase text-[#738078]">Margin Periode Final</span>
            <strong class="mt-2 block text-2xl">Rp {{ number_format($ring['total_margin_periode'], 2, ',', '.') }}</strong>
            <span class="text-xs text-[#89948d]">Hak nasabah: Rp {{ number_format($ring['total_hak_nasabah'], 2, ',', '.') }}</span>
        </article>
    </section>

    {{-- Rekap Sandi (Kolom: Jenis, Kategori, Kode, Harga - FR-25) --}}
    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
        <div class="border-b border-[#edf0eb] px-5 py-4">
            <h2 class="font-semibold">Rekap per Jenis &amp; Sandi Sampah</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Jenis</th>
                        <th class="px-5 py-3 font-semibold">Kategori</th>
                        <th class="px-5 py-3 font-semibold">Kode</th>
                        <th class="px-5 py-3 font-semibold">Harga</th>
                        <th class="px-5 py-3 font-semibold">Total Berat</th>
                        <th class="px-5 py-3 font-semibold">Hak Nasabah (Fix)</th>
                        <th class="px-5 py-3 font-semibold">Margin BSS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf0eb]">
                    @forelse ($report['rekapSandi'] as $row)
                        <tr>
                            <td class="px-5 py-3 font-medium">{{ $row['jenis'] }}</td>
                            <td class="px-5 py-3">{{ $row['kategori'] }}</td>
                            <td class="px-5 py-3 font-mono font-semibold text-[#087a59]">{{ $row['kode'] }}</td>
                            <td class="px-5 py-3">Rp {{ number_format($row['harga'], 2, ',', '.') }}/kg</td>
                            <td class="px-5 py-3">{{ number_format($row['total_berat'], 3, ',', '.') }} kg</td>
                            <td class="px-5 py-3">Rp {{ number_format($row['nilai_fix'], 2, ',', '.') }}</td>
                            <td class="px-5 py-3">Rp {{ number_format($row['margin_bss'], 2, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-[#738078]">Belum tersedia data pada filter periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Laporan Kas/Saldo Tabungan Nasabah (FR-35) --}}
    @if ($report['sumberDana'] !== 'kas')
        <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
            <div class="border-b border-[#edf0eb] px-5 py-4">
                <h2 class="font-semibold">Laporan Kas / Saldo Tabungan Nasabah</h2>
                <p class="text-xs text-[#738078]">Format mutasi: Kredit (nilai setoran final), Debet (pencairan), Saldo berjalan.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[780px] text-left text-sm">
                    <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                        <tr>
                            <th class="px-4 py-3 font-semibold">No</th>
                            <th class="px-4 py-3 font-semibold">Nama Nasabah</th>
                            <th class="px-4 py-3 font-semibold">Tanggal Transaksi</th>
                            <th class="px-4 py-3 font-semibold">Sandi dan Berat</th>
                            <th class="px-4 py-3 font-semibold">Debet</th>
                            <th class="px-4 py-3 font-semibold">Kredit</th>
                            <th class="px-4 py-3 font-semibold">Saldo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf0eb]">
                        @forelse ($report['mutasiTabungan'] as $m)
                            <tr>
                                <td class="px-4 py-3">{{ $m['no'] }}</td>
                                <td class="px-4 py-3 font-medium">{{ $m['nama_nasabah'] }}</td>
                                <td class="px-4 py-3">{{ $m['tanggal'] }}</td>
                                <td class="px-4 py-3">{{ $m['sandi_berat'] }} <span class="ml-1 text-xs text-[#738078]">({{ $m['status_label'] }})</span></td>
                                <td class="px-4 py-3 text-red-700">{{ $m['debet'] > 0 ? 'Rp ' . number_format($m['debet'], 2, ',', '.') : '—' }}</td>
                                <td class="px-4 py-3 text-[#087a59]">{{ $m['kredit'] > 0 ? 'Rp ' . number_format($m['kredit'], 2, ',', '.') : '—' }}</td>
                                <td class="px-4 py-3 font-semibold">Rp {{ number_format($m['saldo'], 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-[#738078]">Belum tersedia mutasi tabungan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- Laporan Kas BSS (Terpisah) --}}
    @if ($report['sumberDana'] !== 'tabungan')
        <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
            <div class="border-b border-[#edf0eb] px-5 py-4">
                <h2 class="font-semibold">Laporan Kas BSS (Terpisah dari Dana Tabungan Nasabah)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Tanggal</th>
                            <th class="px-4 py-3 font-semibold">Jenis Arus</th>
                            <th class="px-4 py-3 font-semibold">Kategori</th>
                            <th class="px-4 py-3 font-semibold">Keterangan</th>
                            <th class="px-4 py-3 font-semibold">Nominal</th>
                            <th class="px-4 py-3 font-semibold">Saldo Berjalan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf0eb]">
                        @forelse ($report['kasTransaksis'] as $k)
                            <tr>
                                <td class="px-4 py-3">{{ $k->tanggal_transaksi?->format('d M Y') }}</td>
                                <td class="px-4 py-3 font-medium {{ $k->jenis_arus === 'Pemasukan' ? 'text-[#087a59]' : 'text-red-700' }}">{{ $k->jenis_arus }}</td>
                                <td class="px-4 py-3">{{ $k->kategori_kas }}</td>
                                <td class="px-4 py-3">{{ $k->keterangan }}</td>
                                <td class="px-4 py-3">Rp {{ number_format((float) $k->nominal, 2, ',', '.') }}</td>
                                <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $k->saldo_berjalan, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-[#738078]">Belum tersedia transaksi Kas BSS pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

@elseif ($page === 'audit')
    {{-- Log Aktivitas / Audit (Admin & Ketua Read-Only) --}}
    <section>
        <p class="text-sm font-semibold text-[#168262]">{{ $roleMeta['label'] }}</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight">Log Aktivitas / Audit</h1>
        <p class="mt-2 text-sm text-[#738078]">Jejak aksi kritikal berisi User ID, waktu, alasan, serta data sebelum dan sesudah perubahan.</p>
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
        <form method="GET" action="/portal/{{ $roleKey }}/audit" class="flex gap-2 border-b border-[#edf0eb] p-4">
            <input name="q" value="{{ $q }}" placeholder="Cari aksi, tabel, atau alasan..." class="w-full max-w-sm rounded-xl border border-[#dce4dc] px-4 py-2 text-sm outline-none focus:border-[#087a59]">
            <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Cari</button>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Waktu</th>
                        <th class="px-4 py-3 font-semibold">Pengguna (ID)</th>
                        <th class="px-4 py-3 font-semibold">Aksi</th>
                        <th class="px-4 py-3 font-semibold">Tabel / ID</th>
                        <th class="px-4 py-3 font-semibold">Alasan</th>
                        <th class="px-4 py-3 font-semibold">Detail Data</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf0eb]">
                    @forelse ($auditLogs as $log)
                        <tr class="align-top hover:bg-[#fbfcfa]">
                            <td class="whitespace-nowrap px-4 py-3 text-xs">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td class="px-4 py-3">
                                <strong class="block text-xs">{{ $log->user?->nama_lengkap ?? 'Sistem' }}</strong>
                                <span class="text-xs text-[#738078]">ID: {{ $log->user_id ?? '-' }} ({{ $log->user?->role ?? '-' }})</span>
                            </td>
                            <td class="px-4 py-3 font-medium">{{ $log->aksi }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $log->nama_tabel }} #{{ $log->record_id ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $log->alasan ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs">
                                @if ($log->data_sebelum || $log->data_sesudah)
                                    <details>
                                        <summary class="cursor-pointer font-semibold text-[#087a59]">Lihat JSON</summary>
                                        @if ($log->data_sebelum)
                                            <pre class="mt-1 max-w-xs overflow-x-auto rounded bg-gray-50 p-2 text-[10px]">Sebelum: {{ json_encode($log->data_sebelum, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        @endif
                                        @if ($log->data_sesudah)
                                            <pre class="mt-1 max-w-xs overflow-x-auto rounded bg-emerald-50 p-2 text-[10px]">Sesudah: {{ json_encode($log->data_sesudah, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        @endif
                                    </details>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-[#738078]">Belum tersedia catatan audit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endif

