<x-app-layout>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js"></script>

    @php
        $headerColor = $desa->header_color ?? '#047857';
        $accentColor = $desa->accent_color ?? '#10b981';
        $slugDesa = $desa->slug ?? $desa->id;
        $publicUrl = route('public.peta.index', $slugDesa);
        $iframeCode = '<iframe src="' . $publicUrl . '" width="100%" height="780" frameborder="0" style="border:none; border-radius:12px;"></iframe>';
    @endphp

    <div class="py-8 px-4 sm:px-6 lg:px-10 bg-slate-50 theme-bg-main min-h-screen"
         x-data="petaAdminManager()">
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
                        TARSIUS &bull; Informasi Geospasial Desa (WebGIS)
                    </p>
                    <h1 class="text-2xl sm:text-3xl font-black uppercase mt-1">
                        Peta Interaktif Desa
                    </h1>
                    <p class="text-xs opacity-90 mt-1">
                        Kelola titik fasilitas umum, batas wilayah hingga tingkat Dusun/RT (gambar langsung atau upload GeoJSON), serta pin usulan warga.
                    </p>
                </div>
                <a href="{{ $publicUrl }}" target="_blank"
                   class="px-4 py-2.5 rounded-xl bg-white/20 hover:bg-white/30 text-white text-xs font-bold backdrop-blur transition shrink-0">
                    🗺️ Buka Peta Publik ↗
                </a>
            </div>

            @if(session('success'))
                <div class="mb-5 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                    ✅ {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                    <ul class="list-disc pl-5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-white theme-bg-card rounded-2xl border border-slate-200 theme-border p-4 shadow-sm">
                    <p class="text-[11px] font-bold uppercase text-slate-400 theme-text-sub">Titik Lokasi Desa</p>
                    <p class="text-2xl font-black text-emerald-500 mt-1">{{ $lokasis->count() }}</p>
                </div>
                <div class="bg-white theme-bg-card rounded-2xl border border-slate-200 theme-border p-4 shadow-sm">
                    <p class="text-[11px] font-bold uppercase text-slate-400 theme-text-sub">Layer Batas (Desa/Dusun/RT)</p>
                    <p class="text-2xl font-black text-cyan-500 mt-1">{{ $layers->count() }}</p>
                </div>
                <div class="bg-white theme-bg-card rounded-2xl border border-slate-200 theme-border p-4 shadow-sm col-span-2 md:col-span-1">
                    <p class="text-[11px] font-bold uppercase text-slate-400 theme-text-sub">Pin Usulan Warga Tayang</p>
                    <p class="text-2xl font-black text-amber-500 mt-1">{{ $jumlahUsulanBerkoordinat }}</p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 mb-6">
                <button type="button" @click="switchTab('titik')"
                        :class="tab === 'titik' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white theme-bg-card text-slate-700 theme-text-main border-slate-200 theme-border'"
                        class="px-4 py-2.5 rounded-xl border text-xs font-bold transition cursor-pointer">
                    📍 Titik Lokasi & Fasilitas ({{ $lokasis->count() }})
                </button>
                <button type="button" @click="switchTab('layer')"
                        :class="tab === 'layer' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white theme-bg-card text-slate-700 theme-text-main border-slate-200 theme-border'"
                        class="px-4 py-2.5 rounded-xl border text-xs font-bold transition cursor-pointer">
                    🗺️ Batas Wilayah Desa / Dusun / RT ({{ $layers->count() }})
                </button>
                <button type="button" @click="switchTab('wilayah')"
                        :class="tab === 'wilayah' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white theme-bg-card text-slate-700 theme-text-main border-slate-200 theme-border'"
                        class="px-4 py-2.5 rounded-xl border text-xs font-bold transition cursor-pointer">
                    🧭 Titik Pusat & Zoom Default
                </button>
                <button type="button" @click="switchTab('embed')"
                        :class="tab === 'embed' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white theme-bg-card text-slate-700 theme-text-main border-slate-200 theme-border'"
                        class="px-4 py-2.5 rounded-xl border text-xs font-bold transition cursor-pointer">
                    🌐 Link Publik & Kode Embed
                </button>
            </div>

            <!-- TAB 1: KELOLA TITIK LOKASI -->
            <div x-show="tab === 'titik'" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-5 bg-white theme-bg-card rounded-3xl border border-slate-200 theme-border p-6 shadow-sm h-fit">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 theme-border mb-4">
                        <h2 class="text-sm font-black uppercase text-slate-800 theme-text-main"
                            x-text="editId ? '✏️ Edit Titik Lokasi' : '+ Tambah Titik Lokasi Baru'"></h2>
                        <button type="button" x-show="editId" @click="resetForm()"
                                class="text-xs font-bold text-rose-500">Batal Edit</button>
                    </div>

                    <p class="text-[11px] text-slate-500 theme-text-sub mb-3">
                        💡 Klik langsung pada peta di sebelah kanan (bisa ganti ke <strong>Citra Satelit</strong>) untuk mengisi koordinat otomatis.
                    </p>

                    <form :action="editId ? '{{ url('/desa/peta/lokasi') }}/' + editId : '{{ route('desa.peta.lokasi.store') }}'"
                          method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <template x-if="editId">
                            <input type="hidden" name="_method" value="PUT">
                        </template>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Nama Lokasi / Fasilitas *</label>
                            <input type="text" name="nama_lokasi" x-model="form.nama_lokasi" required
                                   placeholder="Contoh: Kantor Desa / Posyandu Melati"
                                   class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Kategori *</label>
                            <select name="kategori" x-model="form.kategori" required
                                    class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs">
                                @foreach($kategoris as $kKey => $kMeta)
                                    <option value="{{ $kKey }}">{{ $kMeta['icon'] }} {{ $kMeta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Alamat / Dusun / RT</label>
                            <input type="text" name="alamat_dusun" x-model="form.alamat_dusun"
                                   placeholder="Contoh: Dusun II RT 004"
                                   class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs">
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Latitude *</label>
                                <input type="text" name="latitude" x-model="form.latitude" required
                                       class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Longitude *</label>
                                <input type="text" name="longitude" x-model="form.longitude" required
                                       class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs font-mono">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Keterangan / Deskripsi</label>
                            <textarea name="deskripsi" x-model="form.deskripsi" rows="2"
                                      placeholder="Jam operasional, kontak, atau keterangan lokasi..."
                                      class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Foto Lokasi (Opsional, Maks. 2MB)</label>
                            <input type="file" name="foto" accept=".jpg,.jpeg,.png" class="w-full text-xs theme-text-sub">
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                            <span x-text="editId ? '💾 Simpan Perubahan Titik' : '📍 Simpan Titik ke Peta'"></span>
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-7 space-y-5">
                    <div class="bg-white theme-bg-card rounded-3xl border border-slate-200 theme-border p-4 shadow-sm">
                        <div id="adminMap" style="height: 360px; width: 100%;" class="rounded-2xl z-10"></div>
                    </div>

                    <div class="bg-white theme-bg-card rounded-3xl border border-slate-200 theme-border p-6 shadow-sm space-y-3">
                        <h3 class="text-sm font-black uppercase text-slate-800 theme-text-main">Daftar Titik Tersimpan</h3>
                        @forelse($lokasis as $lok)
                            @php $km = $kategoris[$lok->kategori] ?? ['label' => $lok->kategori, 'icon' => '📍']; @endphp
                            <div class="p-3.5 rounded-2xl border border-slate-200 theme-border flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-black text-slate-800 theme-text-main">{{ $km['icon'] }} {{ $lok->nama_lokasi }}</span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $lok->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                            {{ $lok->is_active ? 'Tampil' : 'Sembunyi' }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 theme-text-sub mt-0.5">
                                        {{ $km['label'] }} &bull; {{ $lok->alamat_dusun ?? '-' }} ({{ $lok->latitude }}, {{ $lok->longitude }})
                                    </p>
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <button type="button" @click="startEdit(@js($lok))"
                                            class="text-xs font-bold text-amber-500 hover:underline cursor-pointer">Edit</button>
                                    <form action="{{ route('desa.peta.lokasi.toggle', $lok->id) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="text-xs font-bold text-indigo-400 hover:underline cursor-pointer">
                                            {{ $lok->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('desa.peta.lokasi.destroy', $lok->id) }}" method="POST"
                                          onsubmit="return confirm('Hapus titik lokasi ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-bold text-rose-500 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-6">Belum ada titik lokasi desa.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- TAB 2: MULTI-LAYER BATAS WILAYAH (DESA / DUSUN / RT) -->
            <div x-show="tab === 'layer'" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-5 bg-white theme-bg-card rounded-3xl border border-slate-200 theme-border p-6 shadow-sm h-fit">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 theme-border mb-4">
                        <h2 class="text-sm font-black uppercase text-slate-800 theme-text-main"
                            x-text="editLayerId ? '✏️ Edit Layer Batas Wilayah' : '+ Tambah Layer Batas (Desa / Dusun / RT)'"></h2>
                        <button type="button" x-show="editLayerId" @click="resetLayerForm()"
                                class="text-xs font-bold text-rose-500 cursor-pointer">Batal Edit</button>
                    </div>

                    <div class="rounded-xl bg-cyan-500/10 border border-cyan-500/30 p-3 text-[11px] text-cyan-700 dark:text-cyan-300 mb-4 space-y-1">
                        <p class="font-bold">Cara Membuat Batas Dusun atau RT:</p>
                        <p>1. Gunakan ikon <strong>Segilima (Draw a polygon)</strong> di kiri atas peta sebelah kanan untuk menggambar batas RT/Dusun langsung di atas citra satelit, <strong>ATAU</strong></p>
                        <p>2. Unggah file <strong>.geojson</strong> resmi (seperti file batas desa dari BIG).</p>
                    </div>

                    <form :action="editLayerId ? '{{ url('/desa/peta/layer') }}/' + editLayerId : '{{ route('desa.peta.layer.store') }}'"
                          method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <template x-if="editLayerId">
                            <input type="hidden" name="_method" value="PUT">
                        </template>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Nama Layer Wilayah *</label>
                            <input type="text" name="nama_layer" x-model="layerForm.nama_layer" required
                                   placeholder="Contoh: Batas Desa Selinsing / Batas RT 001"
                                   class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs">
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Tingkat / Jenis *</label>
                                <select name="jenis_layer" x-model="layerForm.jenis_layer" required
                                        class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs">
                                    @foreach($jenisLayers as $jKey => $jLabel)
                                        <option value="{{ $jKey }}">{{ $jLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Warna *</label>
                                    <input type="color" name="warna" x-model="layerForm.warna"
                                           class="h-9 w-full rounded-lg border border-slate-300 cursor-pointer">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Transparansi</label>
                                    <input type="number" name="opacity" x-model="layerForm.opacity" step="0.05" min="0.05" max="0.85"
                                           class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-2.5 py-2 text-xs">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Keterangan Wilayah (Opsional)</label>
                            <textarea name="deskripsi" x-model="layerForm.deskripsi" rows="2"
                                      placeholder="Contoh: Wilayah RT 001 Dusun I, jumlah 65 KK..."
                                      class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">
                                Upload File .geojson (Opsional jika sudah menggambar di peta)
                            </label>
                            <input type="file" name="geojson_file" accept=".geojson,.json" class="w-full text-xs theme-text-sub">
                        </div>

                        <input type="hidden" name="geojson_text" x-model="drawnGeojson">

                        <div x-show="drawnGeojson" class="text-[11px] font-bold text-emerald-500">
                            ✅ Poligon hasil gambar di peta siap disimpan!
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                            <span x-text="editLayerId ? '💾 Simpan Perubahan Layer' : '<span x-text="editLayerId ? '💾 Simpan Perubahan Layer' : '💾 Simpan Layer Batas Wilayah'"></span>'"></span>
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-7 space-y-5">
                    <div class="bg-white theme-bg-card rounded-3xl border border-slate-200 theme-border p-4 shadow-sm">
                        <div id="layerDrawMap" style="height: 420px; width: 100%;" class="rounded-2xl z-10"></div>
                    </div>

                    <div class="bg-white theme-bg-card rounded-3xl border border-slate-200 theme-border p-6 shadow-sm space-y-3">
                        <h3 class="text-sm font-black uppercase text-slate-800 theme-text-main">Daftar Layer Batas Tersimpan</h3>
                        @forelse($layers as $lay)
                            <div class="p-3.5 rounded-2xl border border-slate-200 theme-border flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="w-4 h-4 rounded-md shrink-0 border border-white/40" style="background:{{ $lay->warna }}"></span>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-black text-slate-800 theme-text-main">{{ $lay->nama_layer }}</span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                                {{ $jenisLayers[$lay->jenis_layer] ?? $lay->jenis_layer }}
                                            </span>
                                        </div>
                                        @if($lay->deskripsi)
                                            <p class="text-[11px] text-slate-500 theme-text-sub mt-0.5">{{ $lay->deskripsi }}</p>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <button type="button" @click="startEditLayer(@js($lay))"
                                            class="text-xs font-bold text-amber-500 hover:underline cursor-pointer">Edit</button>
                                    <form action="{{ route('desa.peta.layer.toggle', $lay->id) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="text-xs font-bold text-indigo-400 hover:underline cursor-pointer">
                                            {{ $lay->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('desa.peta.layer.destroy', $lay->id) }}" method="POST"
                                          onsubmit="return confirm('Hapus layer wilayah ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-bold text-rose-500 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-6">Belum ada layer batas wilayah. Unggah file GeoJSON atau gambar batas Dusun/RT di peta atas.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- TAB 3: PUSAT PETA -->
            <div x-show="tab === 'wilayah'" class="bg-white theme-bg-card rounded-3xl border border-slate-200 theme-border p-6 shadow-sm max-w-2xl">
                <h2 class="text-base font-black text-slate-800 theme-text-main uppercase mb-4">Pengaturan Titik Pusat & Zoom Bawaan</h2>
                <form action="{{ route('desa.peta.wilayah.update') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Center Latitude *</label>
                            <input type="text" name="center_lat" value="{{ $wilayah->center_lat }}" required
                                   class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Center Longitude *</label>
                            <input type="text" name="center_lng" value="{{ $wilayah->center_lng }}" required
                                   class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 theme-text-main mb-1">Zoom Awal (10–19) *</label>
                            <input type="number" name="zoom_level" min="10" max="19" value="{{ $wilayah->zoom_level }}" required
                                   class="w-full rounded-xl border border-slate-300 theme-border theme-bg-main theme-text-main px-3 py-2 text-xs">
                        </div>
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                        💾 Simpan Pengaturan Pusat Peta
                    </button>
                </form>
            </div>

            <!-- TAB 4: EMBED -->
            <div x-show="tab === 'embed'" class="bg-white theme-bg-card rounded-3xl border border-slate-200 theme-border p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-black text-slate-800 theme-text-main uppercase">Link Publik & Kode Embed Website Desa</h2>
                    <a href="{{ $publicUrl }}" target="_blank" class="text-xs font-bold text-emerald-500">🔗 Buka Peta ↗</a>
                </div>
                <textarea readonly rows="3" onclick="this.select()"
                          class="w-full text-xs font-mono bg-slate-50 theme-bg-main theme-text-main border border-slate-300 theme-border rounded-xl p-3">{{ $iframeCode }}</textarea>
            </div>

        </div>
    </div>

    <script>
        function petaAdminManager() {
            return {
                tab: 'titik',
                editId: null,
                editLayerId: null,
                map: null,
                drawMap: null,
                drawnItems: null,
                marker: null,
                drawnGeojson: '',
                layerForm: {
                    nama_layer: '',
                    jenis_layer: 'dusun',
                    warna: '#10b981',
                    opacity: 0.25,
                    deskripsi: ''
                },
                form: {
                    nama_lokasi: '',
                    kategori: 'pemerintahan',
                    alamat_dusun: '',
                    latitude: '{{ $wilayah->center_lat }}',
                    longitude: '{{ $wilayah->center_lng }}',
                    deskripsi: ''
                },
                switchTab(target) {
                    this.tab = target;
                    setTimeout(() => {
                        if (target === 'titik' && this.map) this.map.invalidateSize();
                        if (target === 'layer') {
                            if (!this.drawMap) this.initDrawMap();
                            else this.drawMap.invalidateSize();
                        }
                    }, 150);
                },
                init() {
                    this.$nextTick(() => {
                        const lat = parseFloat(this.form.latitude);
                        const lng = parseFloat(this.form.longitude);
                        this.map = L.map('adminMap').setView([lat, lng], {{ $wilayah->zoom_level }});

                        const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' });
                        const satelit = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { attribution: '&copy; Esri Satellite' });

                        osm.addTo(this.map);
                        L.control.layers({ 'Peta Jalan': osm, 'Citra Satelit': satelit }).addTo(this.map);

                        this.marker = L.marker([lat, lng], { draggable: true }).addTo(this.map);
                        this.marker.on('dragend', (e) => {
                            const pos = e.target.getLatLng();
                            this.form.latitude = pos.lat.toFixed(7);
                            this.form.longitude = pos.lng.toFixed(7);
                        });

                        this.map.on('click', (e) => {
                            this.form.latitude = e.latlng.lat.toFixed(7);
                            this.form.longitude = e.latlng.lng.toFixed(7);
                            this.marker.setLatLng(e.latlng);
                        });

                        @js($lokasis).forEach(item => {
                            L.circleMarker([parseFloat(item.latitude), parseFloat(item.longitude)], {
                                radius: 7, color: '#059669', fillColor: '#10b981', fillOpacity: 0.85
                            }).addTo(this.map).bindPopup('<strong>' + item.nama_lokasi + '</strong>');
                        });
                    });
                },
                initDrawMap() {
                    const lat = parseFloat('{{ $wilayah->center_lat }}');
                    const lng = parseFloat('{{ $wilayah->center_lng }}');
                    this.drawMap = L.map('layerDrawMap').setView([lat, lng], {{ $wilayah->zoom_level }});

                    const satelit = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { attribution: '&copy; Esri Satellite' });
                    const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' });

                    satelit.addTo(this.drawMap);
                    L.control.layers({ 'Citra Satelit': satelit, 'Peta Jalan': osm }).addTo(this.drawMap);

                    // Tampilkan layer yang sudah ada
                    const allBounds = L.latLngBounds();
                    @js($layers).forEach(lay => {
                        if (lay.geojson_data) {
                            const g = L.geoJSON(lay.geojson_data, {
                                style: { color: lay.warna, weight: 2.5, fillOpacity: lay.opacity }
                            }).addTo(this.drawMap).bindPopup('<strong>' + lay.nama_layer + '</strong>');
                            if (g.getBounds().isValid()) allBounds.extend(g.getBounds());
                        }
                    });
                    if (allBounds.isValid()) this.drawMap.fitBounds(allBounds);

                    // Alat gambar poligon untuk Dusun/RT
                    this.drawnItems = new L.FeatureGroup();
                    const drawnItems = this.drawnItems;
                    this.drawMap.addLayer(drawnItems);

                    const drawControl = new L.Control.Draw({
                        edit: { featureGroup: drawnItems },
                        draw: {
                            polygon: { allowIntersection: false, showArea: true },
                            polyline: true,
                            rectangle: true,
                            circle: false,
                            circlemarker: false,
                            marker: false
                        }
                    });
                    this.drawMap.addControl(drawControl);

                    this.drawMap.on(L.Draw.Event.CREATED, (e) => {
                        drawnItems.clearLayers();
                        drawnItems.addLayer(e.layer);
                        this.drawnGeojson = JSON.stringify(drawnItems.toGeoJSON());
                    });

                    this.drawMap.on(L.Draw.Event.EDITED, () => {
                        this.drawnGeojson = JSON.stringify(drawnItems.toGeoJSON());
                    });
                },
                startEdit(item) {
                    this.editId = item.id;
                    this.form = {
                        nama_lokasi: item.nama_lokasi,
                        kategori: item.kategori,
                        alamat_dusun: item.alamat_dusun || '',
                        latitude: item.latitude,
                        longitude: item.longitude,
                        deskripsi: item.deskripsi || ''
                    };
                    const pos = [parseFloat(item.latitude), parseFloat(item.longitude)];
                    this.marker.setLatLng(pos);
                    this.map.setView(pos, 16);
                },
                resetForm() {
                    this.editId = null;
                    this.form = {
                        nama_lokasi: '',
                        kategori: 'pemerintahan',
                        alamat_dusun: '',
                        latitude: '{{ $wilayah->center_lat }}',
                        longitude: '{{ $wilayah->center_lng }}',
                        deskripsi: ''
                    };
                },
                startEditLayer(lay) {
                    this.editLayerId = lay.id;
                    this.drawnGeojson = '';
                    this.layerForm = {
                        nama_layer: lay.nama_layer || '',
                        jenis_layer: lay.jenis_layer || 'dusun',
                        warna: lay.warna || '#10b981',
                        opacity: lay.opacity ?? 0.25,
                        deskripsi: lay.deskripsi || ''
                    };
                    if (this.drawMap && this.drawnItems && lay.geojson_data) {
                        this.drawnItems.clearLayers();
                        const editable = L.geoJSON(lay.geojson_data, {
                            style: { color: lay.warna || '#10b981', weight: 3 }
                        });
                        editable.eachLayer(l => this.drawnItems.addLayer(l));
                        if (this.drawnItems.getBounds().isValid()) {
                            this.drawMap.fitBounds(this.drawnItems.getBounds(), { padding: [30, 30] });
                        }
                    }
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },
                resetLayerForm() {
                    this.editLayerId = null;
                    this.drawnGeojson = '';
                    if (this.drawnItems) this.drawnItems.clearLayers();
                    this.layerForm = {
                        nama_layer: '',
                        jenis_layer: 'dusun',
                        warna: '#10b981',
                        opacity: 0.25,
                        deskripsi: ''
                    };
                },
                startEditLayer(lay) {
                    this.editLayerId = lay.id;
                    this.drawnGeojson = '';
                    this.layerForm = {
                        nama_layer: lay.nama_layer || '',
                        jenis_layer: lay.jenis_layer || 'dusun',
                        warna: lay.warna || '#10b981',
                        opacity: lay.opacity ?? 0.25,
                        deskripsi: lay.deskripsi || ''
                    };
                    if (this.drawMap && this.drawnItems && lay.geojson_data) {
                        this.drawnItems.clearLayers();
                        const editable = L.geoJSON(lay.geojson_data, {
                            style: { color: lay.warna || '#10b981', weight: 3 }
                        });
                        editable.eachLayer(l => this.drawnItems.addLayer(l));
                        if (this.drawnItems.getBounds().isValid()) {
                            this.drawMap.fitBounds(this.drawnItems.getBounds(), { padding: [30, 30] });
                        }
                    }
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },
                resetLayerForm() {
                    this.editLayerId = null;
                    this.drawnGeojson = '';
                    if (this.drawnItems) this.drawnItems.clearLayers();
                    this.layerForm = {
                        nama_layer: '',
                        jenis_layer: 'dusun',
                        warna: '#10b981',
                        opacity: 0.25,
                        deskripsi: ''
                    };
                }
            };
        }
    </script>
</x-app-layout>
