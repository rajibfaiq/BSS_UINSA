@if ($page === 'dashboard')
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-[#168262]">Petugas Piket</p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight sm:text-4xl">Dashboard Petugas</h1>
            <p class="mt-2 text-sm text-[#738078]">Pantau pelayanan penimbangan dan setoran yang Anda catat hari ini.</p>
        </div>
        <a href="/portal/petugas/input-setoran" class="rounded-xl bg-[#087a59] px-5 py-3 text-sm font-semibold text-white hover:bg-[#066849]">+ Input Setoran</a>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-sm text-[#718078]">Setoran Hari Ini</span>
            <strong class="mt-3 block text-2xl">{{ $setoranHariIni }}</strong>
            <span class="mt-1 block text-xs text-[#89948d]">Transaksi valid tercatat</span>
        </article>
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-sm text-[#718078]">Total Berat Hari Ini</span>
            <strong class="mt-3 block text-2xl">{{ number_format($totalBeratHariIni, 3, ',', '.') }} kg</strong>
            <span class="mt-1 block text-xs text-[#89948d]">Akumulasi hari ini</span>
        </article>
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-sm text-[#718078]">Belum Terkunci</span>
            <strong class="mt-3 block text-2xl">{{ $menungguPengepulan }}</strong>
            <span class="mt-1 block text-xs text-[#89948d]">Status Tercatat (bisa di-void)</span>
        </article>
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-sm text-[#718078]">Periode Berjalan</span>
            <strong class="mt-3 block text-2xl">{{ number_format((float) ($periodeBerjalan?->total_berat_kg ?? 0), 3, ',', '.') }} kg</strong>
            <span class="mt-1 block text-xs text-[#89948d]">Target otomatis: 1.000 kg</span>
        </article>
    </section>

    <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
        <div class="flex items-start justify-between">
            <div>
                <h2 class="text-lg font-semibold">Setoran Terakhir Anda</h2>
                <p class="mt-1 text-sm text-[#738078]">Terikat ke akun {{ $currentUser->nama_lengkap }}.</p>
            </div>
            <a href="/portal/petugas/riwayat-setoran" class="text-sm font-semibold text-[#087a59]">Lihat semua →</a>
        </div>
        <div class="mt-5 divide-y divide-[#edf0eb]">
            @forelse ($recentSetorans as $st)
                <div class="flex items-center justify-between py-3">
                    <div>
                        <strong class="text-sm">{{ $st->kode_nota }} · {{ $st->nasabah?->user?->nama_lengkap }}</strong>
                        <span class="block text-xs text-[#738078]">{{ $st->sandi?->kode }} {{ $st->sandi?->jenis }} · {{ number_format((float) $st->berat_kg, 3, ',', '.') }} kg · Rp {{ number_format((float) $st->estimasi_nilai, 2, ',', '.') }} (Estimasi, tidak mengikat)</span>
                    </div>
                    <span class="rounded-full bg-[#edf6ee] px-3 py-1 text-xs font-semibold text-[#28704f]">{{ $st->status }}</span>
                </div>
            @empty
                <p class="py-4 text-sm text-[#738078]">Belum tersedia catatan setoran.</p>
            @endforelse
        </div>
    </section>

@elseif ($page === 'input-setoran')
    {{-- UC-02 / FR-05, FR-06, FR-07, FR-23, BR-03, BR-04, BR-16 --}}
    <section>
        <p class="text-sm font-semibold text-[#168262]">Petugas Piket</p>
        <h1 class="mt-1 text-3xl font-semibold">Input Setoran Sampah</h1>
        <p class="mt-2 text-sm text-[#738078]">Pilih nasabah aktif, pilih sandi, dan masukkan berat dalam kg (maks. 3 angka desimal). Tidak ada opsi donasi di formulir setoran.</p>
    </section>

    <form method="POST" action="/setoran/simpan" class="grid gap-5 xl:grid-cols-2">
        @csrf
        <section class="space-y-5 rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
            <div>
                <h2 class="text-lg font-semibold">01 · Pilih Nasabah Aktif</h2>
                <p class="mt-1 text-sm text-[#738078]">Cari nama atau nomor rekening. Hanya nasabah aktif yang dapat dipilih.</p>
                <input type="text" id="filterNasabahInput" onkeyup="filterNasabahOptions()" placeholder="Ketik nama atau no. rekening..." class="mt-3 w-full rounded-xl border border-[#dce4dc] px-4 py-2.5 text-sm outline-none focus:border-[#087a59]">
                <select id="selectNasabah" name="nasabah_id" required class="mt-3 w-full rounded-xl border border-[#dce4dc] bg-white px-4 py-3 text-sm">
                    <option value="">-- Pilih Nasabah Aktif --</option>
                    @foreach ($nasabahsAktif as $n)
                        <option value="{{ $n->id }}" @selected(old('nasabah_id') == $n->id)>{{ $n->no_rekening }} — {{ $n->user?->nama_lengkap }} ({{ $n->kategori ?? 'Mahasiswa' }})</option>
                    @endforeach
                </select>
            </div>

            <div class="rounded-xl bg-[#f5f8f4] p-4 text-xs leading-5 text-[#53645b]">
                <strong class="block text-[#183b31]">Informasi Periode Berjalan</strong>
                <p class="mt-1">Kode: <strong>{{ $periodeBerjalan?->kode_periode ?? 'Otomatis dibuat saat simpan' }}</strong> · Akumulasi: <strong>{{ number_format((float) ($periodeBerjalan?->total_berat_kg ?? 0), 3, ',', '.') }} / 1.000 kg</strong></p>
                <p class="mt-1">Jika total berat mencapai ≥ 1.000 kg, periode otomatis berstatus <strong>Terbentuk</strong> dan setoran dikunci.</p>
            </div>
        </section>

        <section class="space-y-4 rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold">02 · Rincian Penimbangan</h2>
                    <p class="mt-1 text-sm text-[#738078]">Satuan kg, maksimal 3 angka desimal (contoh: 1.250).</p>
                </div>
                <button type="button" onclick="tambahBarisSetoran()" class="rounded-xl border border-[#dce4dc] px-3 py-2 text-xs font-semibold text-[#087a59] hover:bg-[#eaf4ed]">+ Tambah Sandi</button>
            </div>

            <div id="setoranItemsContainer" class="space-y-3">
                <div class="setoran-item grid gap-3 rounded-xl border border-[#edf0eb] bg-[#fbfcfa] p-3 sm:grid-cols-[1.4fr_0.9fr_auto]">
                    <label class="text-xs font-medium">Sandi Sampah
                        <select name="items[0][sandi_id]" required onchange="hitungEstimasi()" class="sandi-select mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5 text-sm">
                            <option value="" data-harga="0">-- Pilih Sandi --</option>
                            @foreach ($sandisAktif as $s)
                                <option value="{{ $s->id }}" data-harga="{{ (float) $s->harga_acuan }}">{{ $s->kode }} — {{ $s->jenis }} (Rp {{ number_format((float) $s->harga_acuan, 0, ',', '.') }}/kg)</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-xs font-medium">Berat (kg)
                        <input type="text" inputmode="decimal" name="items[0][berat_kg]" required oninput="hitungEstimasi()" placeholder="0.000" class="berat-input mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5 text-sm">
                    </label>
                    <div class="flex items-end">
                        <span class="item-estimasi rounded-lg bg-[#eaf4ed] px-3 py-2.5 text-xs font-semibold text-[#087a59]">Rp 0</span>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-4">
                <p class="flex justify-between text-sm"><span>Total berat</span><strong id="totalBeratText">0,000 kg</strong></p>
                <p class="mt-2 flex justify-between text-sm"><span>Estimasi total nilai</span><strong id="totalEstimasiText">Rp 0,00</strong></p>
                <span class="mt-2 block text-xs font-semibold text-amber-800">Estimasi, tidak mengikat — Snapshot harga acuan disimpan pada transaksi.</span>
            </div>

            <p class="text-xs leading-5 text-[#87938c]">Petugas pencatat: <strong>{{ $currentUser->nama_lengkap }}</strong> (otomatis terikat ke akun login).</p>
            <button type="submit" class="w-full rounded-xl bg-[#087a59] px-4 py-3 font-semibold text-white hover:bg-[#066849]">Simpan Setoran</button>
        </section>
    </form>

    <script>
        let itemIndex = 1;
        function filterNasabahOptions() {
            const q = document.getElementById('filterNasabahInput').value.toLowerCase();
            const sel = document.getElementById('selectNasabah');
            for (const opt of sel.options) {
                if (!opt.value) continue;
                opt.hidden = !opt.text.toLowerCase().includes(q);
            }
        }
        function tambahBarisSetoran() {
            const container = document.getElementById('setoranItemsContainer');
            const first = container.querySelector('.setoran-item');
            const clone = first.cloneNode(true);
            clone.querySelector('.sandi-select').name = `items[${itemIndex}][sandi_id]`;
            clone.querySelector('.sandi-select').value = '';
            clone.querySelector('.berat-input').name = `items[${itemIndex}][berat_kg]`;
            clone.querySelector('.berat-input').value = '';
            clone.querySelector('.item-estimasi').textContent = 'Rp 0';
            container.appendChild(clone);
            itemIndex++;
        }
        function hitungEstimasi() {
            let totalBerat = 0;
            let totalEst = 0;
            document.querySelectorAll('.setoran-item').forEach(row => {
                const sel = row.querySelector('.sandi-select');
                const harga = parseFloat(sel.options[sel.selectedIndex]?.dataset?.harga || 0);
                const beratRaw = (row.querySelector('.berat-input').value || '').replace(',', '.');
                const berat = parseFloat(beratRaw) || 0;
                const est = berat * harga;
                totalBerat += berat;
                totalEst += est;
                row.querySelector('.item-estimasi').textContent = 'Rp ' + est.toLocaleString('id-ID', {minimumFractionDigits: 0, maximumFractionDigits: 2});
            });
            document.getElementById('totalBeratText').textContent = totalBerat.toLocaleString('id-ID', {minimumFractionDigits: 3, maximumFractionDigits: 3}) + ' kg';
            document.getElementById('totalEstimasiText').textContent = 'Rp ' + totalEst.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
    </script>

@elseif ($page === 'riwayat-setoran')
    {{-- UC-02 / FR-08: Riwayat Setoran & Void Pra-Kunci --}}
    <section>
        <p class="text-sm font-semibold text-[#168262]">Petugas Piket</p>
        <h1 class="mt-1 text-3xl font-semibold">Riwayat Setoran</h1>
        <p class="mt-2 text-sm text-[#738078]">Void hanya dapat dilakukan oleh petugas pencatat pada transaksi berstatus <strong>Tercatat</strong> (sebelum terkunci) dengan alasan wajib.</p>
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
        <form method="GET" action="/portal/petugas/riwayat-setoran" class="flex flex-col gap-3 border-b border-[#edf0eb] p-4 sm:flex-row sm:items-center sm:justify-between">
            <input name="q" value="{{ $q }}" placeholder="Cari kode nota, nama nasabah, atau no. rekening..." class="rounded-xl border border-[#dce4dc] px-4 py-2.5 text-sm outline-none sm:w-80">
            <div class="flex gap-2">
                <select name="status" class="rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua status</option>
                    @foreach (['Tercatat', 'Terkunci', 'Sudah Dikepulkan', 'Void'] as $st)
                        <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2.5 text-sm font-semibold text-white">Filter</button>
            </div>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Kode Nota</th>
                        <th class="px-4 py-3 font-semibold">Tanggal</th>
                        <th class="px-4 py-3 font-semibold">Nasabah</th>
                        <th class="px-4 py-3 font-semibold">Sandi</th>
                        <th class="px-4 py-3 font-semibold">Berat</th>
                        <th class="px-4 py-3 font-semibold">Estimasi (Tidak Mengikat)</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf0eb]">
                    @forelse ($setorans as $st)
                        <tr class="hover:bg-[#fbfcfa]">
                            <td class="px-4 py-3 font-mono text-xs font-semibold">{{ $st->kode_nota }}</td>
                            <td class="px-4 py-3">{{ $st->tanggal_setor?->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3">{{ $st->nasabah?->user?->nama_lengkap }} <span class="block text-xs text-[#738078]">{{ $st->nasabah?->no_rekening }}</span></td>
                            <td class="px-4 py-3">{{ $st->sandi?->kode }} — {{ $st->sandi?->jenis }}</td>
                            <td class="px-4 py-3">{{ number_format((float) $st->berat_kg, 3, ',', '.') }} kg</td>
                            <td class="px-4 py-3">Rp {{ number_format((float) $st->estimasi_nilai, 2, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold
                                    {{ $st->status === 'Void' ? 'bg-red-100 text-red-800' : ($st->status === 'Tercatat' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                    {{ $st->status }}
                                </span>
                                @if ($st->status === 'Void' && $st->alasan_void)
                                    <span class="mt-1 block text-[11px] text-red-700">Alasan: {{ $st->alasan_void }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($st->status === 'Tercatat' && (int) $st->petugas_id === (int) $currentUser->id)
                                    <button type="button" onclick="openVoidModal({{ $st->id }}, @js($st->kode_nota))" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Void</button>
                                @elseif ($st->status === 'Tercatat')
                                    <span class="text-xs text-[#738078]">Petugas lain</span>
                                @else
                                    <span class="text-xs text-[#738078]">Terkunci</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-8 text-center text-[#738078]">Data setoran belum tersedia.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div id="modalVoid" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 p-4">
        <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Void Transaksi <span id="voidNotaLabel"></span></h2>
                <button type="button" onclick="document.getElementById('modalVoid').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
            </div>
            <p class="mt-2 text-xs text-[#738078]">Baris transaksi tidak akan dihapus dan tetap tercatat di Audit Log beserta alasan pembatalan.</p>
            <form id="formVoid" method="POST" action="" class="mt-4 space-y-4">
                @csrf
                <label class="block text-sm font-medium">Alasan pembatalan (wajib)
                    <textarea name="alasan" required minlength="3" rows="3" placeholder="Jelaskan kesalahan pencatatan..." class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5 text-sm"></textarea>
                </label>
                <div class="flex gap-2">
                    <button type="button" onclick="document.getElementById('modalVoid').classList.add('hidden')" class="flex-1 rounded-xl border border-[#dce4dc] py-2.5 text-sm font-semibold">Batal</button>
                    <button type="submit" class="flex-1 rounded-xl bg-red-600 py-2.5 text-sm font-semibold text-white">Konfirmasi Void</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        function openVoidModal(id, kode) {
            document.getElementById('formVoid').action = '/setoran/' + id + '/void';
            document.getElementById('voidNotaLabel').textContent = kode;
            document.getElementById('modalVoid').classList.remove('hidden');
        }
    </script>
@endif

