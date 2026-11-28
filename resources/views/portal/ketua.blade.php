@if ($page === 'dashboard')
    <section>
        <p class="text-sm font-semibold text-[#168262]">Ketua BSS</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight sm:text-4xl">Dashboard Ketua</h1>
        <p class="mt-2 text-sm text-[#738078]">Tinjau periode pengepulan terbentuk, isi tarif margin per sandi, dan sahkan finalisasi periode.</p>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-sm text-[#718078]">Menunggu Pengesahan</span>
            <strong class="mt-3 block text-2xl">{{ $menungguPengesahan }}</strong>
            <a href="/portal/ketua/pengesahan" class="mt-1 block text-xs font-semibold text-[#087a59]">Tinjau Periode →</a>
        </article>
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-sm text-[#718078]">Setoran Bulan Ini</span>
            <strong class="mt-3 block text-2xl">{{ $setoranBulanIni }}</strong>
            <span class="mt-1 block text-xs text-[#89948d]">{{ number_format($beratBulanIni, 3, ',', '.') }} kg tercatat</span>
        </article>
        <article class="rounded-2xl border border-amber-200 bg-amber-50/40 p-5 shadow-sm">
            <span class="text-sm text-amber-800">Posisi Kas BSS</span>
            <strong class="mt-3 block text-2xl text-amber-950">Rp {{ number_format($saldoKas, 2, ',', '.') }}</strong>
            <span class="mt-1 block text-xs text-amber-700">Terpisah dari dana nasabah</span>
        </article>
        <article class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-5 shadow-sm">
            <span class="text-sm text-[#087a59]">Periode Final</span>
            <strong class="mt-3 block text-2xl text-[#087a59]">{{ $periodeFinalCount }}</strong>
            <span class="mt-1 block text-xs text-[#53645b]">Dana Nasabah: Rp {{ number_format($totalDanaTabungan, 2, ',', '.') }}</span>
        </article>
    </section>

    <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold">Periode Menunggu Tarif Margin &amp; Pengesahan</h2>
            <a href="/portal/ketua/pengesahan" class="text-sm font-semibold text-[#087a59]">Buka Pengesahan →</a>
        </div>
        <div class="mt-4 divide-y divide-[#edf0eb]">
            @forelse ($pendingPeriodes as $per)
                <div class="flex items-center justify-between py-3">
                    <div>
                        <strong class="text-sm">{{ $per->kode_periode }}</strong>
                        <span class="block text-xs text-[#738078]">Total berat: {{ number_format((float) $per->total_berat_kg, 3, ',', '.') }} kg · Nota: {{ $per->total_nota !== null ? 'Rp ' . number_format((float) $per->total_nota, 2, ',', '.') : 'Belum diinput Bendahara' }}</span>
                    </div>
                    <a href="/portal/ketua/pengesahan" class="rounded-lg bg-[#e8f3e9] px-3 py-1.5 text-xs font-semibold text-[#087a59]">Isi Tarif &amp; Finalisasi</a>
                </div>
            @empty
                <p class="py-4 text-sm text-[#738078]">Belum ada periode yang menunggu pengesahan.</p>
            @endforelse
        </div>
    </section>

@elseif ($page === 'pengesahan')
    {{-- UC-04 / FR-12, FR-13, FR-14, FR-15: Tarif Margin & Finalisasi Periode --}}
    <section>
        <p class="text-sm font-semibold text-[#168262]">Ketua BSS</p>
        <h1 class="mt-1 text-3xl font-semibold">Pengesahan Periode Pengepulan</h1>
        <p class="mt-2 text-sm text-[#738078]">Isi tarif margin per kg (awalnya NULL) untuk setiap sandi pada periode terbentuk. Nilai tidak boleh negatif atau melebihi harga acuan. Finalisasi mengunci periode, memperbarui Saldo Fix nasabah, Dana Tabungan Nasabah, dan mencatat margin ke Kas BSS.</p>
    </section>

    <section class="space-y-5">
        @forelse ($periodes as $per)
            <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#edf0eb] pb-4">
                    <div>
                        <strong class="text-lg">{{ $per->kode_periode }}</strong>
                        <span class="ml-2 rounded-full px-3 py-1 text-xs font-semibold
                            {{ $per->status === 'Final' ? 'bg-emerald-100 text-emerald-800' : ($per->status === 'Berjalan' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800') }}">
                            {{ $per->status }}
                        </span>
                        <p class="mt-1 text-xs text-[#738078]">
                            Total Berat: <strong>{{ number_format((float) $per->total_berat_kg, 3, ',', '.') }} kg</strong>
                            @if ($per->total_nota !== null) · Total Nota Bendahara: <strong>Rp {{ number_format((float) $per->total_nota, 2, ',', '.') }}</strong> @endif
                            @if ($per->status === 'Final') · Hak Nasabah: <strong>Rp {{ number_format((float) $per->total_hak_nasabah, 2, ',', '.') }}</strong> · Margin Kas BSS: <strong>Rp {{ number_format((float) $per->total_margin_bss, 2, ',', '.') }}</strong> @endif
                        </p>
                    </div>
                    @if (in_array($per->status, ['Terbentuk', 'Diajukan'], true))
                        <form method="POST" action="/periode/{{ $per->id }}/finalisasi" onsubmit="return confirm('Finalisasi periode {{ $per->kode_periode }}? Status akan menjadi Final, Saldo Fix nasabah & Margin Kas BSS akan dicatat secara atomik.')">
                            @csrf
                            <button type="submit" class="rounded-xl bg-[#087a59] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#066849]">Finalisasi &amp; Sahkan Periode</button>
                        </form>
                    @endif
                </div>

                @if ($per->tarifSandis->isNotEmpty())
                    @if (in_array($per->status, ['Terbentuk', 'Diajukan'], true))
                        <form method="POST" action="/periode/{{ $per->id }}/tarif" class="mt-4 space-y-3">
                            @csrf
                            <div class="overflow-x-auto rounded-xl border border-[#edf0eb]">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-[#f7f9f6] uppercase text-[#78857d]">
                                        <tr>
                                            <th class="px-3 py-2.5">Sandi</th>
                                            <th class="px-3 py-2.5">Total Berat</th>
                                            <th class="px-3 py-2.5">Harga Acuan</th>
                                            <th class="px-3 py-2.5">Tarif Margin/kg (Rp)</th>
                                            <th class="px-3 py-2.5">Harga Fix/kg</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#edf0eb]">
                                        @foreach ($per->tarifSandis as $idx => $ts)
                                            <tr>
                                                <td class="px-3 py-2.5 font-semibold">{{ $ts->sandi?->kode }} — {{ $ts->sandi?->jenis }}</td>
                                                <td class="px-3 py-2.5">{{ number_format((float) $ts->total_berat_sandi_kg, 3, ',', '.') }} kg</td>
                                                <td class="px-3 py-2.5">Rp {{ number_format((float) $ts->harga_acuan_periode, 2, ',', '.') }}</td>
                                                <td class="px-3 py-2.5">
                                                    <input type="hidden" name="tarifs[{{ $idx }}][tarif_id]" value="{{ $ts->id }}">
                                                    <input type="number" step="0.01" min="0" max="{{ (float) $ts->harga_acuan_periode }}" name="tarifs[{{ $idx }}][nilai]" value="{{ $ts->tarif_margin_per_kg }}" placeholder="Wajib diisi..." class="w-36 rounded-lg border border-[#dce4dc] px-3 py-1.5 text-xs">
                                                </td>
                                                <td class="px-3 py-2.5 font-semibold text-[#087a59]">
                                                    {{ $ts->harga_fix_per_kg !== null ? 'Rp ' . number_format((float) $ts->harga_fix_per_kg, 2, ',', '.') : 'Menunggu tarif' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <button type="submit" class="rounded-xl border border-[#087a59] px-4 py-2 text-xs font-semibold text-[#087a59] hover:bg-[#eaf4ed]">Simpan Tarif Margin</button>
                        </form>
                    @else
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
                                            <td class="px-3 py-2">{{ $ts->tarif_margin_per_kg !== null ? 'Rp ' . number_format((float) $ts->tarif_margin_per_kg, 2, ',', '.') : 'NULL (Berjalan)' }}</td>
                                            <td class="px-3 py-2 font-semibold text-[#087a59]">{{ $ts->harga_fix_per_kg !== null ? 'Rp ' . number_format((float) $ts->harga_fix_per_kg, 2, ',', '.') : '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                @endif
            </article>
        @empty
            <div class="rounded-2xl border border-[#e3e9e2] bg-white p-8 text-center text-sm text-[#738078]">Belum tersedia periode pengepulan.</div>
        @endforelse
    </section>

@elseif ($page === 'buku-tabungan')
    <section>
        <p class="text-sm font-semibold text-[#168262]">Ketua BSS (Mode Baca)</p>
        <h1 class="mt-1 text-3xl font-semibold">Buku Tabungan Nasabah</h1>
        <p class="mt-2 text-sm text-[#738078]">Total Dana Tabungan Nasabah: <strong>Rp {{ number_format($totalDanaTabungan, 2, ',', '.') }}</strong></p>
    </section>
    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#f7f9f6] text-xs uppercase text-[#78857d]">
                    <tr><th class="px-4 py-3">No. Rekening</th><th class="px-4 py-3">Nasabah</th><th class="px-4 py-3">Saldo Fix</th><th class="px-4 py-3">Tertahan</th><th class="px-4 py-3">Tersedia</th></tr>
                </thead>
                <tbody class="divide-y divide-[#edf0eb]">
                    @forelse ($nasabahs as $n)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $n->no_rekening }}</td>
                            <td class="px-4 py-3 font-medium">{{ $n->user?->nama_lengkap }}</td>
                            <td class="px-4 py-3">Rp {{ number_format((float) ($n->bukuTabungan?->saldo_fix_total ?? 0), 2, ',', '.') }}</td>
                            <td class="px-4 py-3">Rp {{ number_format((float) ($n->bukuTabungan?->saldo_tertahan_pencairan ?? 0), 2, ',', '.') }}</td>
                            <td class="px-4 py-3 font-semibold text-[#087a59]">Rp {{ number_format((float) ($n->bukuTabungan?->saldo_tersedia ?? 0), 2, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-[#738078]">Data belum tersedia.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

@elseif ($page === 'buku-kas')
    <section>
        <p class="text-sm font-semibold text-[#168262]">Ketua BSS (Mode Baca)</p>
        <h1 class="mt-1 text-3xl font-semibold">Buku Kas BSS</h1>
        <p class="mt-2 text-sm text-[#738078]">Saldo Kas BSS saat ini: <strong>Rp {{ number_format($saldoKas, 2, ',', '.') }}</strong> (terpisah dari Dana Tabungan Nasabah).</p>
    </section>
    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#f7f9f6] text-xs uppercase text-[#78857d]">
                    <tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Arus</th><th class="px-4 py-3">Kategori</th><th class="px-4 py-3">Keterangan</th><th class="px-4 py-3">Nominal</th><th class="px-4 py-3">Saldo Berjalan</th></tr>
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
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-[#738078]">Data belum tersedia.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endif

