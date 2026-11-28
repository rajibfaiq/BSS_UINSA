@if ($page === 'dashboard')
    <section>
        <p class="text-sm font-semibold text-[#168262]">Admin</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight sm:text-4xl">Dashboard Admin</h1>
        <p class="mt-2 text-sm text-[#738078]">Kelola master sandi &amp; harga acuan, pengguna &amp; pemisahan peran, impor keanggotaan, koreksi buku tabungan beraudit, dan reset cadangan.</p>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-sm text-[#718078]">Pengguna Aktif</span>
            <strong class="mt-3 block text-2xl">{{ $penggunaAktifCount }}</strong>
            <a href="/portal/admin/pengguna" class="mt-1 block text-xs font-semibold text-[#087a59]">Kelola pengguna →</a>
        </article>
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-sm text-[#718078]">Master Sandi</span>
            <strong class="mt-3 block text-2xl">{{ $masterSandiCount }}</strong>
            <span class="mt-1 block text-xs text-[#89948d]">{{ $sandiAktifCount }} aktif</span>
        </article>
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-sm text-[#718078]">Riwayat Impor</span>
            <strong class="mt-3 block text-2xl">{{ $imporCount }}</strong>
            <a href="/portal/admin/impor" class="mt-1 block text-xs font-semibold text-[#087a59]">Impor keanggotaan →</a>
        </article>
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <span class="text-sm text-[#718078]">Aktivitas Hari Ini</span>
            <strong class="mt-3 block text-2xl">{{ $aktivitasHariIni }}</strong>
            <a href="/portal/admin/audit" class="mt-1 block text-xs font-semibold text-[#087a59]">Lihat Audit Log →</a>
        </article>
    </section>

    <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
        <h2 class="text-lg font-semibold">Aktivitas Audit Terbaru</h2>
        <div class="mt-4 divide-y divide-[#edf0eb]">
            @forelse ($recentAudits as $log)
                <div class="flex items-center justify-between py-3 text-sm">
                    <div>
                        <strong class="block">{{ $log->aksi }}</strong>
                        <span class="text-xs text-[#738078]">{{ $log->user?->nama_lengkap ?? 'Sistem' }} · {{ $log->nama_tabel }} #{{ $log->record_id }}</span>
                    </div>
                    <span class="text-xs text-[#738078]">{{ $log->created_at?->format('d M Y H:i') }}</span>
                </div>
            @empty
                <p class="py-4 text-sm text-[#738078]">Belum ada log aktivitas.</p>
            @endforelse
        </div>
    </section>

@elseif ($page === 'pengguna')
    {{-- UC-10 / FR-28, FR-29, FR-33, NFR-05: Pengguna, Peran (SoD), Nonaktifkan, Reset Cadangan --}}
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-[#168262]">Admin</p>
            <h1 class="mt-1 text-3xl font-semibold">Pengguna &amp; Peran</h1>
            <p class="mt-2 max-w-3xl text-sm text-[#738078]">Aturan Pemisahan Tugas (Segregation of Duties): kombinasi terlarang (mis. Admin + Ketua BSS atau Bendahara) ditolak sistem. Penonaktifan nasabah menghentikan login tanpa menghapus riwayat.</p>
        </div>
        <button type="button" onclick="document.getElementById('modalTambahUser').classList.remove('hidden')" class="rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white">+ Tambah Pengguna</button>
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
        <form method="GET" action="/portal/admin/pengguna" class="flex flex-wrap justify-between gap-3 border-b border-[#edf0eb] p-4">
            <input name="q" value="{{ $q }}" placeholder="Cari nama atau email..." class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm sm:w-80">
            <div class="flex gap-2">
                <select name="status" class="rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                    <option value="">Semua status</option>
                    <option value="Aktif" @selected($statusFilter === 'Aktif')>Aktif</option>
                    <option value="Nonaktif" @selected($statusFilter === 'Nonaktif')>Nonaktif</option>
                </select>
                <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Filter</button>
            </div>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead class="bg-[#f7f9f6] text-xs uppercase text-[#78857d]">
                    <tr>
                        <th class="px-4 py-3">Nama &amp; Email</th>
                        <th class="px-4 py-3">Peran</th>
                        <th class="px-4 py-3">No. Rekening</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf0eb]">
                    @foreach ($users as $u)
                        <tr>
                            <td class="px-4 py-3"><strong>{{ $u->nama_lengkap }}</strong><span class="block text-xs text-[#738078]">{{ $u->email }}</span></td>
                            <td class="px-4 py-3">
                                <span class="font-medium capitalize">{{ $u->role }}</span>
                                @if ($u->secondary_role)
                                    <span class="ml-1 rounded bg-[#eef2ec] px-2 py-0.5 text-xs">+ {{ $u->secondary_role }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $u->nasabah?->no_rekening ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $u->status_akun === 'Aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">{{ $u->status_akun }}</span>
                            </td>
                            <td class="flex flex-wrap gap-2 px-4 py-3">
                                <button type="button" onclick="openEditUser({{ $u->id }}, @js($u->nama_lengkap), @js($u->role), @js($u->secondary_role ?? ''), @js($u->status_akun))" class="rounded-lg border border-[#dce4dc] px-2.5 py-1 text-xs font-semibold text-[#37614e]">Edit</button>
                                <button type="button" onclick="openResetPwd({{ $u->id }}, @js($u->nama_lengkap))" class="rounded-lg border border-blue-200 px-2.5 py-1 text-xs font-semibold text-blue-700">Reset Sandi</button>
                                @if ($u->status_akun === 'Aktif' && (int) $u->id !== (int) $currentUser->id)
                                    <form method="POST" action="/pengguna/{{ $u->id }}/nonaktifkan" onsubmit="return confirm('Nonaktifkan akun {{ $u->nama_lengkap }}? Riwayat transaksi tetap tersimpan.')">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-semibold text-red-700">Nonaktifkan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Modal Tambah Pengguna --}}
    <div id="modalTambahUser" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 p-4">
        <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-3xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Tambah Pengguna Baru</h2>
                <button type="button" onclick="document.getElementById('modalTambahUser').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
            </div>
            <form method="POST" action="/pengguna/simpan" class="mt-4 space-y-3">
                @csrf
                <label class="block text-sm font-medium">Nama Lengkap<input name="nama_lengkap" required class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <label class="block text-sm font-medium">Email Login<input type="email" name="email" required class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <label class="block text-sm font-medium">Peran Utama
                    <select name="role" required class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                        @foreach (config('bss.roles') as $rk => $rl)
                            <option value="{{ $rk }}">{{ $rl }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium">Peran Tambahan (Opsional, tunduk Pemisahan Tugas)
                    <select name="secondary_role" class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                        <option value="">-- Tidak ada --</option>
                        @foreach (config('bss.roles') as $rk => $rl)
                            <option value="{{ $rk }}">{{ $rl }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium">Kata Sandi (min. 8 karakter)<input type="password" name="password" required minlength="8" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <button type="submit" class="w-full rounded-xl bg-[#087a59] py-3 text-sm font-semibold text-white">Buat Akun</button>
            </form>
        </div>
    </div>

    {{-- Modal Edit Pengguna --}}
    <div id="modalEditUser" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 p-4">
        <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Edit Pengguna &amp; Peran</h2>
                <button type="button" onclick="document.getElementById('modalEditUser').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
            </div>
            <form id="formEditUser" method="POST" action="" class="mt-4 space-y-3">
                @csrf
                @method('PUT')
                <label class="block text-sm font-medium">Nama Lengkap<input id="euNama" name="nama_lengkap" required class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <label class="block text-sm font-medium">Peran Utama
                    <select id="euRole" name="role" required class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                        @foreach (config('bss.roles') as $rk => $rl)
                            <option value="{{ $rk }}">{{ $rl }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium">Peran Tambahan (Opsional)
                    <select id="euSecRole" name="secondary_role" class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                        <option value="">-- Tidak ada --</option>
                        @foreach (config('bss.roles') as $rk => $rl)
                            <option value="{{ $rk }}">{{ $rl }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium">Status Akun
                    <select id="euStatus" name="status_akun" required class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                        <option value="Aktif">Aktif</option>
                        <option value="Nonaktif">Nonaktif</option>
                    </select>
                </label>
                <button type="submit" class="w-full rounded-xl bg-[#087a59] py-3 text-sm font-semibold text-white">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    {{-- Modal Reset Kata Sandi Cadangan (FR-33) --}}
    <div id="modalResetPwd" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 p-4">
        <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Reset Kata Sandi Cadangan: <span id="rpNama"></span></h2>
                <button type="button" onclick="document.getElementById('modalResetPwd').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
            </div>
            <p class="mt-1 text-xs text-[#738078]">Gunakan fitur ini setelah memverifikasi identitas pengguna secara langsung (jika email tidak dapat diakses).</p>
            <form id="formResetPwd" method="POST" action="" class="mt-4 space-y-3">
                @csrf
                <label class="block text-sm font-medium">Kata Sandi Baru (min. 8 karakter)<input type="password" name="password" required minlength="8" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <label class="block text-sm font-medium">Konfirmasi Kata Sandi Baru<input type="password" name="password_confirmation" required minlength="8" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <label class="block text-sm font-medium">Alasan / Catatan Verifikasi<input name="alasan" value="Verifikasi identitas langsung oleh Admin" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <button type="submit" class="w-full rounded-xl bg-[#087a59] py-3 text-sm font-semibold text-white">Reset Kata Sandi</button>
            </form>
        </div>
    </div>

    <script>
        function openEditUser(id, nama, role, sec, status) {
            document.getElementById('formEditUser').action = '/pengguna/' + id;
            document.getElementById('euNama').value = nama;
            document.getElementById('euRole').value = role;
            document.getElementById('euSecRole').value = sec;
            document.getElementById('euStatus').value = status;
            document.getElementById('modalEditUser').classList.remove('hidden');
        }
        function openResetPwd(id, nama) {
            document.getElementById('formResetPwd').action = '/pengguna/' + id + '/reset-password';
            document.getElementById('rpNama').textContent = nama;
            document.getElementById('modalResetPwd').classList.remove('hidden');
        }
    </script>

@elseif ($page === 'buku-tabungan')
    {{-- UC-13 / FR-30, BR-14: Koreksi Buku Tabungan Nasabah Beraudit --}}
    <section>
        <p class="text-sm font-semibold text-[#168262]">Admin</p>
        <h1 class="mt-1 text-3xl font-semibold">Mengelola &amp; Koreksi Buku Tabungan Nasabah</h1>
        <p class="mt-2 text-sm text-[#738078]">Setiap koreksi wajib disertai alasan dan bukti pendukung yang sah serta tercatat di Audit Log. Transaksi periode Final tidak diubah langsung, melainkan melalui mekanisme penyesuaian khusus pada tabel <code>koreksi_tabungan</code>.</p>
    </section>

    <div class="grid gap-6 xl:grid-cols-[0.8fr_1.2fr]">
        <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
            <h2 class="font-semibold">Pilih Nasabah</h2>
            <form method="GET" action="/portal/admin/buku-tabungan" class="mt-3 flex gap-2">
                <input name="q" value="{{ $q }}" placeholder="Cari nama / no. rekening..." class="min-w-0 flex-1 rounded-xl border border-[#dce4dc] px-3 py-2 text-sm">
                <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-xs font-semibold text-white">Cari</button>
            </form>
            <div class="mt-4 max-h-96 divide-y divide-[#edf0eb] overflow-y-auto">
                @foreach ($nasabahs as $n)
                    <a href="/portal/admin/buku-tabungan?nasabah_id={{ $n->id }}" class="block py-3 px-2 rounded-lg {{ $selectedNasabah?->id === $n->id ? 'bg-[#eaf4ed]' : 'hover:bg-[#f7f9f6]' }}">
                        <strong class="block text-sm">{{ $n->user?->nama_lengkap }}</strong>
                        <span class="text-xs text-[#738078]">{{ $n->no_rekening }} · Fix: Rp {{ number_format((float) ($n->bukuTabungan?->saldo_fix_total ?? 0), 2, ',', '.') }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        @if ($selectedNasabah)
            <section class="space-y-5">
                <div class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-semibold">{{ $selectedNasabah->user?->nama_lengkap }} ({{ $selectedNasabah->no_rekening }})</h2>
                    <div class="mt-3 grid grid-cols-3 gap-3 text-xs">
                        <div class="rounded-xl bg-[#f5f8f4] p-3"><span>Saldo Fix</span><strong class="mt-1 block text-sm">Rp {{ number_format((float) ($selectedNasabah->bukuTabungan?->saldo_fix_total ?? 0), 2, ',', '.') }}</strong></div>
                        <div class="rounded-xl bg-[#f5f8f4] p-3"><span>Tertahan</span><strong class="mt-1 block text-sm">Rp {{ number_format((float) ($selectedNasabah->bukuTabungan?->saldo_tertahan_pencairan ?? 0), 2, ',', '.') }}</strong></div>
                        <div class="rounded-xl bg-[#eaf4ed] p-3"><span class="text-[#087a59]">Saldo Tersedia</span><strong class="mt-1 block text-sm text-[#087a59]">Rp {{ number_format((float) ($selectedNasabah->bukuTabungan?->saldo_tersedia ?? 0), 2, ',', '.') }}</strong></div>
                    </div>
                </div>

                {{-- Penyesuaian Khusus Periode Final / Tambah Catatan Berbukti --}}
                <form method="POST" action="/koreksi-tabungan/penyesuaian" enctype="multipart/form-data" class="space-y-3 rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
                    @csrf
                    <input type="hidden" name="nasabah_id" value="{{ $selectedNasabah->id }}">
                    <h3 class="font-semibold">Penyesuaian Khusus Periode Final / Penambahan Catatan Berbukti</h3>
                    <p class="text-xs text-[#738078]">Memperbarui Saldo Fix nasabah, total Dana Tabungan Nasabah, dan Audit Log secara atomik.</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="text-xs font-medium">Jenis Koreksi
                            <select name="jenis_koreksi" required class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                                <option value="Penyesuaian Periode Final">Penyesuaian Periode Final</option>
                                <option value="Penambahan Catatan">Penambahan Catatan</option>
                                <option value="Pembatalan Transaksi Final">Pembatalan Transaksi Final</option>
                            </select>
                        </label>
                        <label class="text-xs font-medium">Nominal Selisih (Rp, positif tambah / negatif kurang)
                            <input type="number" step="0.01" name="nominal_selisih" required placeholder="Mis. 5000 atau -5000" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm">
                        </label>
                        <label class="text-xs font-medium">Setoran Asal (opsional)
                            <select name="setoran_asal_id" class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                                <option value="">-- Tidak terikat setoran --</option>
                                @foreach ($selectedSetorans as $st)
                                    <option value="{{ $st->id }}">{{ $st->kode_nota }} ({{ $st->status }})</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-xs font-medium">Periode Asal Final (opsional)
                            <select name="periode_asal_id" class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                                <option value="">-- Pilih Periode Final --</option>
                                @foreach ($periodesFinal as $pf)
                                    <option value="{{ $pf->id }}">{{ $pf->kode_periode }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    <label class="block text-xs font-medium">Alasan Koreksi (wajib)
                        <textarea name="alasan" required minlength="5" rows="2" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></textarea>
                    </label>
                    <label class="block text-xs font-medium">Bukti Pendukung (JPG/PNG/PDF, wajib)
                        <input type="file" name="bukti_pendukung" required accept=".jpg,.jpeg,.png,.pdf" class="mt-1 block w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-xs">
                    </label>
                    <button type="submit" class="rounded-xl bg-[#087a59] px-5 py-2.5 text-sm font-semibold text-white">Terapkan Penyesuaian Beraudit</button>
                </form>

                {{-- Transaksi Setoran Nasabah (Koreksi Non-Final) --}}
                <div class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
                    <div class="border-b border-[#edf0eb] px-5 py-3 font-semibold text-sm">Daftar Setoran Nasabah</div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#f7f9f6] uppercase text-[#78857d]">
                                <tr><th class="px-3 py-2">Nota</th><th class="px-3 py-2">Sandi</th><th class="px-3 py-2">Berat</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Aksi</th></tr>
                            </thead>
                            <tbody class="divide-y divide-[#edf0eb]">
                                @forelse ($selectedSetorans as $st)
                                    <tr>
                                        <td class="px-3 py-2 font-mono font-semibold">{{ $st->kode_nota }}</td>
                                        <td class="px-3 py-2">{{ $st->sandi?->kode }} — {{ $st->sandi?->jenis }}</td>
                                        <td class="px-3 py-2">{{ number_format((float) $st->berat_kg, 3, ',', '.') }} kg</td>
                                        <td class="px-3 py-2">{{ $st->status }}</td>
                                        <td class="px-3 py-2">
                                            @if ($st->status !== 'Sudah Dikepulkan' && $st->status !== 'Void' && (! $st->periode || ! $st->periode->isFinal()))
                                                <button type="button" onclick="openKoreksiNonFinal({{ $st->id }}, @js($st->kode_nota), {{ $st->sandi_id }}, {{ (float) $st->berat_kg }})" class="rounded border border-[#087a59] px-2 py-1 font-semibold text-[#087a59]">Koreksi Non-Final</button>
                                            @else
                                                <span class="text-[#738078]">Final / Void (Gunakan Penyesuaian Khusus)</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-3 py-6 text-center text-[#738078]">Belum ada setoran.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Riwayat Koreksi Tabungan --}}
                @if ($selectedKoreksis->isNotEmpty())
                    <div class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
                        <h3 class="text-sm font-semibold">Riwayat Koreksi Tabungan</h3>
                        <div class="mt-3 divide-y divide-[#edf0eb] text-xs">
                            @foreach ($selectedKoreksis as $k)
                                <div class="py-2">
                                    <strong>{{ $k->jenis_koreksi }}</strong> ({{ $k->nominal_selisih >= 0 ? '+' : '' }}Rp {{ number_format((float) $k->nominal_selisih, 2, ',', '.') }})
                                    <p class="text-[#738078]">Alasan: {{ $k->alasan }} · Oleh: {{ $k->dibuatOleh?->nama_lengkap }} · <a href="{{ asset('storage/' . $k->bukti_pendukung_path) }}" target="_blank" class="font-semibold text-[#087a59] underline">Bukti ↗</a></p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>
        @endif
    </div>

    {{-- Modal Koreksi Non-Final --}}
    <div id="modalKoreksiNF" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 p-4">
        <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Koreksi Non-Final <span id="knfNota"></span></h2>
                <button type="button" onclick="document.getElementById('modalKoreksiNF').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
            </div>
            <form id="formKnf" method="POST" action="" enctype="multipart/form-data" class="mt-4 space-y-3">
                @csrf
                <label class="block text-sm font-medium">Sandi Sampah
                    <select id="knfSandi" name="sandi_id" required class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                        @foreach ($sandisAll ?? [] as $sa)
                            <option value="{{ $sa->id }}">{{ $sa->kode }} — {{ $sa->jenis }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium">Berat Baru (kg, maks. 3 desimal)<input id="knfBerat" type="text" name="berat_kg" required class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></label>
                <label class="block text-sm font-medium">Alasan Koreksi (wajib)<textarea name="alasan" required minlength="5" rows="2" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></textarea></label>
                <label class="block text-sm font-medium">Bukti Pendukung (wajib)<input type="file" name="bukti_pendukung" required accept=".jpg,.jpeg,.png,.pdf" class="mt-1 block w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-xs"></label>
                <button type="submit" class="w-full rounded-xl bg-[#087a59] py-3 text-sm font-semibold text-white">Simpan Koreksi Non-Final</button>
            </form>
        </div>
    </div>
    <script>
        function openKoreksiNonFinal(id, nota, sandiId, berat) {
            document.getElementById('formKnf').action = '/koreksi-tabungan/non-final/' + id;
            document.getElementById('knfNota').textContent = nota;
            document.getElementById('knfSandi').value = sandiId;
            document.getElementById('knfBerat').value = berat;
            document.getElementById('modalKoreksiNF').classList.remove('hidden');
        }
    </script>

@elseif ($page === 'impor')
    {{-- UC-09 / FR-27: Impor Data Keanggotaan --}}
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-[#168262]">Admin</p>
            <h1 class="mt-1 text-3xl font-semibold">Impor Data Keanggotaan</h1>
            <p class="mt-2 max-w-3xl text-sm text-[#738078]">Unggah berkas CSV atau XLSX sesuai template, tinjau pratinjau hasil validasi (duplikat/tidak valid ditandai), lalu konfirmasi untuk menyimpan.</p>
        </div>
        <a href="/impor/template" class="rounded-xl border border-[#087a59] bg-white px-4 py-2.5 text-sm font-semibold text-[#087a59] hover:bg-[#eaf4ed]">Unduh Template (.xlsx)</a>
    </section>

    <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-7">
        <form method="POST" action="/impor/preview" enctype="multipart/form-data" class="rounded-2xl border-2 border-dashed border-[#cbd9cc] bg-[#f9fbf8] px-5 py-10 text-center">
            @csrf
            <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-[#e7f2e9] text-2xl text-[#087a59]">↑</span>
            <h2 class="mt-4 text-lg font-semibold">Unggah Data Keanggotaan (CSV / XLSX)</h2>
            <p class="mt-1 text-xs text-[#738078]">Kolom wajib berurutan: <code>nama_lengkap, email, no_hp, nim_nip_identitas, kategori, alamat</code></p>
            <div class="mt-5 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <input type="file" name="file" required accept=".csv,.xlsx" class="rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-xs">
                <button type="submit" class="rounded-xl bg-[#087a59] px-5 py-2.5 text-sm font-semibold text-white">Periksa &amp; Pratinjau</button>
            </div>
        </form>

        @if (! empty($imporPreview))
            <div class="mt-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-[#f5f8f4] p-4">
                    <div class="text-sm">
                        <strong>Pratinjau: {{ $imporPreview['nama_file'] }}</strong>
                        <span class="ml-3 text-xs text-[#087a59]">Valid: {{ $imporPreview['valid_count'] }}</span>
                        <span class="ml-3 text-xs text-red-700">Ditolak/Duplikat: {{ $imporPreview['invalid_count'] }}</span>
                    </div>
                    <div class="flex gap-2">
                        <form method="POST" action="/impor/batal">
                            @csrf
                            <button type="submit" class="rounded-xl border border-[#dce4dc] bg-white px-4 py-2 text-xs font-semibold">Batal</button>
                        </form>
                        @if ($imporPreview['valid_count'] > 0)
                            <form method="POST" action="/impor/konfirmasi">
                                @csrf
                                <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-xs font-semibold text-white">Konfirmasi &amp; Simpan Data Valid ({{ $imporPreview['valid_count'] }})</button>
                            </form>
                        @endif
                    </div>
                </div>
                <div class="overflow-x-auto rounded-xl border border-[#edf0eb]">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#f7f9f6] uppercase text-[#78857d]">
                            <tr><th class="px-3 py-2">Baris</th><th class="px-3 py-2">Nama</th><th class="px-3 py-2">Email</th><th class="px-3 py-2">No. HP</th><th class="px-3 py-2">Identitas</th><th class="px-3 py-2">Status Pemeriksaan</th></tr>
                        </thead>
                        <tbody class="divide-y divide-[#edf0eb]">
                            @foreach ($imporPreview['rows'] as $row)
                                <tr class="{{ $row['valid'] ? '' : 'bg-red-50/60' }}">
                                    <td class="px-3 py-2">{{ $row['baris'] }}</td>
                                    <td class="px-3 py-2 font-medium">{{ $row['nama_lengkap'] }}</td>
                                    <td class="px-3 py-2">{{ $row['email'] }}</td>
                                    <td class="px-3 py-2">{{ $row['no_hp'] }}</td>
                                    <td class="px-3 py-2">{{ $row['nim_nip_identitas'] }}</td>
                                    <td class="px-3 py-2 font-semibold {{ $row['valid'] ? 'text-[#087a59]' : 'text-red-700' }}">
                                        {{ $row['valid'] ? 'Valid (Siap disimpan)' : 'Ditolak: ' . $row['error'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
        <div class="border-b border-[#edf0eb] px-5 py-4 font-semibold">Riwayat Log Impor Keanggotaan</div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#f7f9f6] text-xs uppercase text-[#78857d]">
                    <tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Nama File</th><th class="px-4 py-3">Total Baris</th><th class="px-4 py-3">Berhasil</th><th class="px-4 py-3">Ditolak</th><th class="px-4 py-3">Admin</th></tr>
                </thead>
                <tbody class="divide-y divide-[#edf0eb]">
                    @forelse ($imporLogs as $log)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $log->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 font-medium">{{ $log->nama_file }}</td>
                            <td class="px-4 py-3">{{ $log->total_baris }}</td>
                            <td class="px-4 py-3 font-semibold text-[#087a59]">{{ $log->berhasil_disimpan }}</td>
                            <td class="px-4 py-3 font-semibold text-red-700">{{ $log->gagal_duplikat }}</td>
                            <td class="px-4 py-3 text-xs">{{ $log->diimporOleh?->nama_lengkap ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-[#738078]">Belum ada riwayat impor.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endif

