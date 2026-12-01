<x-app-layout>
    @php
        $headerColor = $desa->header_color ?? '#047857';
        $accentColor = $desa->accent_color ?? '#10b981';
        $slugDesa = $desa->slug ?? $desa->id;
        $publicUrl = route('public.usulan.index', $slugDesa);
        $iframeCode = '<iframe src="' . $publicUrl . '" width="100%" height="1200" frameborder="0" style="border:none; border-radius:12px;"></iframe>';
    @endphp

    <div class="py-8 px-4 sm:px-6 lg:px-10 bg-slate-50 theme-bg-main min-h-screen"
         x-data="{ tab: 'daftar' }">
        <div class="max-w-7xl mx-auto">

            <div class="mb-4">
                <a href="{{ route('desa.dashboard') }}"
                   class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 theme-text-sub hover:text-slate-800">
                    ← Kembali ke Hub Utama TARSIUS
                </a>
            </div>

            <div style="background: linear-gradient(135deg, {{ $headerColor }}, {{ $accentColor }});"
                 class="rounded-[2rem] p-7 text-white mb-6 shadow-lg flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <p class="text-[10px] font-extrabold uppercase tracking-widest opacity-90">
                        TARSIUS &bull; Ruang Partisipasi Warga
                    </p>
                    <h1 class="text-2xl sm:text-3xl font-black uppercase mt-1">
                        Usulan Pembangunan Desa
                    </h1>
                    <p class="text-xs opacity-90 mt-1">
                        Moderasi usulan warga sebelum ditayangkan, pantau jumlah dukungan, dan perbarui progres Musdes hingga RKPDes.
                    </p>
                </div>
                <a href="{{ $publicUrl }}" target="_blank"
                   class="px-4 py-2.5 rounded-xl bg-white/20 hover:bg-white/30 text-white text-xs font-bold backdrop-blur transition shrink-0">
                    🔗 Buka Halaman Publik Warga ↗
                </a>
            </div>

            @if(session('success'))
                <div class="mb-5 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                    ✅ {{ session('success') }}
                </div>
            @endif

            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
                <div class="bg-white theme-bg-card rounded-2xl border border-slate-200 theme-border p-4 shadow-sm">
                    <p class="text-[11px] font-bold uppercase text-slate-400 theme-text-sub">Menunggu Moderasi</p>
                    <p class="text-2xl font-black text-amber-500 mt-1">{{ $stats['menunggu_moderasi'] }}</p>
                </div>
                <div class="bg-white theme-bg-card rounded-2xl border border-slate-200 theme-border p-4 shadow-sm">
                    <p class="text-[11px] font-bold uppercase text-slate-400 theme-text-sub">Usulan Tayang</p>
                    <p class="text-2xl font-black text-sky-500 mt-1">{{ $stats['tayang'] }}</p>
                </div>
                <div class="bg-white theme-bg-card rounded-2xl border border-slate-200 theme-border p-4 shadow-sm">
                    <p class="text-[11px] font-bold uppercase text-slate-400 theme-text-sub">Total Dukungan</p>
                    <p class="text-2xl font-black text-indigo-500 mt-1">{{ $stats['total_dukungan'] }}</p>
                </div>
                <div class="bg-white theme-bg-card rounded-2xl border border-slate-200 theme-border p-4 shadow-sm">
                    <p class="text-[11px] font-bold uppercase text-slate-400 theme-text-sub">RKPDes / Dikerjakan</p>
                    <p class="text-2xl font-black text-orange-500 mt-1">{{ $stats['rkpdes_dikerjakan'] }}</p>
                </div>
                <div class="bg-white theme-bg-card rounded-2xl border border-slate-200 theme-border p-4 shadow-sm">
                    <p class="text-[11px] font-bold uppercase text-slate-400 theme-text-sub">Selesai</p>
                    <p class="text-2xl font-black text-emerald-500 mt-1">{{ $stats['selesai'] }}</p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 mb-6">
                <button type="button" @click="tab = 'daftar'"
                        :class="tab === 'daftar' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white theme-bg-card text-slate-700 theme-text-main border-slate-200 theme-border'"
                        class="px-4 py-2.5 rounded-xl border text-xs font-bold transition cursor-pointer">
                    📋 Moderasi & Progres Usulan ({{ $usulans->total() }})
                </button>
                <button type="button" @click="tab = 'embed'"
                        :class="tab === 'embed' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white theme-bg-card text-slate-700 theme-text-main border-slate-200 theme-border'"
                        class="px-4 py-2.5 rounded-xl border text-xs font-bold transition cursor-pointer">
                    🌐 Link Publik & Kode Embed
                </button>
            </div>

            <div x-show="tab === 'daftar'" class="bg-white theme-bg-card rounded-3xl border border-slate-200 theme-border p-6 shadow-sm">
                <form method="GET" class="flex flex-col sm:flex-row gap-3 mb-5">
                    <input type="text" name="q" value="{{ request('q') }}"
                           placeholder="Cari judul usulan, pengusul, atau kode..."
                           class="flex-1 rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3.5 py-2.5 text-xs">
                    <select name="moderasi" class="rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3.5 py-2.5 text-xs">
                        <option value="">Semua Moderasi</option>
                        <option value="pending" @selected(request('moderasi') === 'pending')>Menunggu Moderasi</option>
                        <option value="tayang" @selected(request('moderasi') === 'tayang')>Sudah Tayang</option>
                    </select>
                    <select name="status" class="rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3.5 py-2.5 text-xs">
                        <option value="">Semua Tahapan</option>
                        <option value="dikirim" @selected(request('status') === 'dikirim')>1. Usulan Dikirim</option>
                        <option value="diterima" @selected(request('status') === 'diterima')>2. Diterima</option>
                        <option value="musdes" @selected(request('status') === 'musdes')>3. Dibahas di Musdes</option>
                        <option value="rkpdes" @selected(request('status') === 'rkpdes')>4. Masuk Rencana (RKPDes)</option>
                        <option value="dikerjakan" @selected(request('status') === 'dikerjakan')>5. Sedang Dikerjakan</option>
                        <option value="selesai" @selected(request('status') === 'selesai')>6. Selesai</option>
                        <option value="ditolak" @selected(request('status') === 'ditolak')>Ditolak</option>
                    </select>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold cursor-pointer">
                        Filter
                    </button>
                </form>

                <div class="space-y-4">
                    @forelse($usulans as $u)
                        <div class="p-5 rounded-2xl border border-slate-200 theme-border bg-slate-50/60 dark:bg-slate-900/30">
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                                <div class="lg:col-span-8 space-y-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-black text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg">
                                            {{ $u->kode_usulan }}
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $u->is_approved ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $u->is_approved ? 'Tayang Publik' : 'Menunggu Moderasi' }}
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700">
                                            👍 {{ $u->jumlah_dukungan }} Dukungan
                                        </span>
                                        <span class="text-[11px] text-slate-400 theme-text-sub">
                                            &bull; {{ $u->kategori }}
                                        </span>
                                    </div>

                                    <h3 class="text-sm font-black text-slate-800 theme-text-main">{{ $u->judul }}</h3>
                                    <p class="text-xs text-slate-600 theme-text-sub">
                                        Pengusul: <strong>{{ $u->nama_pengusul }}</strong> (NIK: {{ $u->nik }} &bull; WA: {{ $u->no_hp ?? '-' }}) &bull; Lokasi: {{ $u->lokasi_dusun }}
                                    </p>
                                    <p class="text-xs text-slate-700 theme-text-main leading-relaxed">{{ $u->deskripsi }}</p>

                                    @if($u->foto_pendukung)
                                        <a href="{{ asset('storage/' . $u->foto_pendukung) }}" target="_blank"
                                           class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white theme-bg-card border border-slate-300 theme-border text-[11px] font-semibold text-slate-700 theme-text-main">
                                            🖼️ Lihat Foto Pendukung ↗
                                        </a>
                                    @endif
                                </div>

                                <form action="{{ route('desa.usulan.update-status', $u->id) }}" method="POST"
                                      class="lg:col-span-4 bg-white theme-bg-card p-4 rounded-2xl border border-slate-200 theme-border space-y-2.5">
                                    @csrf
                                    <label class="block text-[11px] font-bold text-slate-500 theme-text-sub uppercase">Moderasi & Progres</label>

                                    <select name="is_approved" class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs">
                                        <option value="0" @selected(!$u->is_approved)>Sembunyikan (Menunggu Moderasi)</option>
                                        <option value="1" @selected($u->is_approved)>Tayangkan di Halaman Publik</option>
                                    </select>

                                    <select name="status" class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs">
                                        <option value="dikirim" @selected($u->status === 'dikirim')>1. Usulan Dikirim</option>
                                        <option value="diterima" @selected($u->status === 'diterima')>2. Diterima</option>
                                        <option value="musdes" @selected($u->status === 'musdes')>3. Dibahas di Musdes</option>
                                        <option value="rkpdes" @selected($u->status === 'rkpdes')>4. Masuk Rencana (RKPDes)</option>
                                        <option value="dikerjakan" @selected($u->status === 'dikerjakan')>5. Sedang Dikerjakan</option>
                                        <option value="selesai" @selected($u->status === 'selesai')>6. Selesai</option>
                                        <option value="ditolak" @selected($u->status === 'ditolak')>Ditolak</option>
                                    </select>

                                    <input type="text" name="tanggapan_desa" value="{{ $u->tanggapan_desa }}"
                                           placeholder="Catatan hasil Musdes / tanggapan desa..."
                                           class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs">

                                    <button type="submit"
                                            class="w-full py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                                        Simpan Perubahan
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-center text-xs text-slate-400 theme-text-sub py-8">Belum ada usulan warga yang masuk.</p>
                    @endforelse
                </div>

                <div class="mt-4">{{ $usulans->links() }}</div>
            </div>

            <div x-show="tab === 'embed'" class="bg-white theme-bg-card rounded-3xl border border-slate-200 theme-border p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-black text-slate-800 theme-text-main uppercase">Link Publik & Kode Embed Website Desa</h2>
                    <a href="{{ $publicUrl }}" target="_blank" class="text-xs font-bold text-emerald-500">🔗 Buka Halaman ↗</a>
                </div>
                <p class="text-xs text-slate-500 theme-text-sub">
                    Salin kode embed di bawah ini untuk menampilkan halaman <strong>Ruang Partisipasi Warga / Usulan Desa</strong> langsung di website desa:
                </p>
                <textarea readonly rows="3" onclick="this.select()"
                          class="w-full text-xs font-mono bg-slate-50 theme-bg-main theme-text-main border border-slate-300 theme-border rounded-xl p-3">{{ $iframeCode }}</textarea>
            </div>

        </div>
    </div>
</x-app-layout>
