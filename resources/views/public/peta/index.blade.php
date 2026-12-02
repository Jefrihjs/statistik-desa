<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Interaktif - {{ $desa->nama_desa }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />
    <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
</head>
<body class="bg-slate-950 text-slate-100 antialiased min-h-screen">
    @php
        $headerColor = $desa->header_color ?? '#047857';
        $accentColor = $desa->accent_color ?? '#10b981';
        $namaDesaLabel = str_starts_with(strtolower(trim($desa->nama_desa)), 'desa ') ? $desa->nama_desa : 'Desa ' . $desa->nama_desa;
        $slugDesa = $desa->slug ?? $desa->id;
    @endphp

    <div class="max-w-7xl mx-auto py-6 px-4" x-data="publicPetaApp()">
        <!-- Header -->
        <div style="background: linear-gradient(135deg, {{ $headerColor }}, {{ $accentColor }});"
             class="rounded-3xl p-6 text-white mb-5 shadow-xl flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-widest opacity-90">
                    🗺️ INFORMASI GEOSPASIAL &bull; {{ strtoupper($namaDesaLabel) }}
                </p>
                <h1 class="text-2xl sm:text-3xl font-black mt-1">Peta Interaktif {{ $namaDesaLabel }}</h1>
                <p class="text-xs opacity-95 mt-1">
                    Batas wilayah desa/dusun/RT, sebaran fasilitas umum, potensi wisata/UMKM, serta titik usulan pembangunan warga.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button" @click="resetView()"
                        class="px-3.5 py-2.5 rounded-xl bg-white/20 hover:bg-white/30 text-white text-xs font-bold backdrop-blur cursor-pointer">
                    🔄 Reset Tampilan
                </button>
                <a href="{{ route('public.usulan.index', $slugDesa) }}"
                   class="px-4 py-2.5 rounded-xl bg-white text-emerald-900 hover:bg-emerald-50 text-xs font-black shadow">
                    💡 Usulkan Lokasi Baru
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Sidebar Kontrol Layer, Kategori & Daftar -->
            <div class="lg:col-span-3 space-y-4">
                <div class="rounded-3xl bg-slate-900 border border-slate-800 p-4 space-y-3">
                    <input type="text" x-model="search" @input="renderMarkers()"
                           placeholder="🔍 Cari lokasi / dusun / RT..."
                           class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3 py-2 text-xs text-white focus:border-emerald-500 focus:outline-none">

                    <!-- Layer Batas Wilayah (Desa / Dusun / RT) -->
                    <template x-if="layers.length > 0">
                        <div class="space-y-1.5 pt-1">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-black uppercase tracking-wider text-cyan-400">Layer Batas Wilayah</span>
                                <button type="button" @click="toggleAllLayers()"
                                        class="text-[10px] font-bold text-slate-400 hover:text-white cursor-pointer"
                                        x-text="allLayersActive ? 'Sembunyikan' : 'Tampilkan'"></button>
                            </div>
                            <div class="max-h-40 overflow-y-auto space-y-1 pr-1">
                                <template x-for="lay in layers" :key="'lay-' + lay.id">
                                    <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-slate-950/80 border border-slate-800 text-xs">
                                        <label class="flex items-center gap-2 cursor-pointer flex-1 min-w-0">
                                            <input type="checkbox" :value="lay.id" x-model="activeLayerIds" @change="renderGeoLayers()"
                                                   class="rounded border-slate-700 bg-slate-900 text-cyan-500">
                                            <span class="w-2.5 h-2.5 rounded-sm shrink-0" :style="'background:' + lay.warna"></span>
                                            <span class="truncate" x-text="lay.nama_layer"></span>
                                        </label>
                                        <button type="button" @click="flyToLayer(lay.id)" title="Fokus ke wilayah ini"
                                                class="text-[10px] px-1.5 py-0.5 rounded bg-slate-800 hover:bg-cyan-600 text-slate-300 hover:text-white cursor-pointer">
                                            Zoom
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- Filter Kategori Titik -->
                    <div class="space-y-1.5 pt-1">
                        <span class="text-[11px] font-black uppercase tracking-wider text-emerald-400">Kategori Titik Lokasi</span>
                        @foreach($kategoris as $kKey => $kMeta)
                            <label class="flex items-center justify-between gap-2 p-2 rounded-xl bg-slate-950/70 border border-slate-800/80 text-xs cursor-pointer">
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" value="{{ $kKey }}" x-model="activeCategories" @change="renderMarkers()"
                                           class="rounded border-slate-700 bg-slate-900 text-emerald-500">
                                    <span>{{ $kMeta['icon'] }} {{ $kMeta['label'] }}</span>
                                </span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-800 text-slate-300"
                                      x-text="countByCat('{{ $kKey }}')"></span>
                            </label>
                        @endforeach

                        <label class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-amber-950/30 border border-amber-700/40 text-xs cursor-pointer">
                            <span class="flex items-center gap-2 text-amber-200 font-semibold">
                                <input type="checkbox" x-model="showUsulan" @change="renderMarkers()"
                                       class="rounded border-amber-700 bg-slate-900 text-amber-500">
                                <span>📌 Usulan Pembangunan Warga</span>
                            </span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-900/70 text-amber-200"
                                  x-text="usulans.length"></span>
                        </label>
                    </div>
                </div>

                <!-- Daftar Titik Terpilih -->
                <div class="rounded-3xl bg-slate-900 border border-slate-800 p-4 max-h-72 overflow-y-auto space-y-2">
                    <h3 class="text-[11px] font-black uppercase text-slate-400 mb-2">Daftar Titik (<span x-text="filteredLokasis.length + filteredUsulans.length"></span>)</h3>
                    <template x-for="item in filteredLokasis" :key="'l-' + item.id">
                        <button type="button" @click="focusPoint(item.lat, item.lng)"
                                class="w-full text-left p-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 border border-slate-800 transition cursor-pointer">
                            <p class="text-xs font-bold text-white" x-text="item.icon + ' ' + item.nama_lokasi"></p>
                            <p class="text-[10px] text-slate-400" x-text="item.alamat_dusun || item.kategori_label"></p>
                        </button>
                    </template>
                    <template x-if="showUsulan">
                        <template x-for="u in filteredUsulans" :key="'u-' + u.id">
                            <button type="button" @click="focusPoint(u.lat, u.lng)"
                                    class="w-full text-left p-2.5 rounded-xl bg-amber-950/20 hover:bg-amber-950/40 border border-amber-800/40 transition cursor-pointer">
                                <p class="text-xs font-bold text-amber-300" x-text="'📌 ' + u.judul"></p>
                                <p class="text-[10px] text-slate-400" x-text="u.status_label + ' • 👍 ' + u.dukungan"></p>
                            </button>
                        </template>
                    </template>
                </div>
            </div>

            <!-- Kanvas Peta -->
            <div class="lg:col-span-9">
                <div class="rounded-3xl bg-slate-900 border border-slate-800 p-3 shadow-xl">
                    <div id="publicMap" class="w-full h-[640px] rounded-2xl z-10"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function publicPetaApp() {
            return {
                map: null,
                clusterGroup: null,
                geoLayerGroup: null,
                geoLayerMap: {},
                search: '',
                layers: @js($layers),
                activeLayerIds: @js($layers->pluck('id')->values()),
                activeCategories: @js(array_keys($kategoris)),
                showUsulan: true,
                lokasis: @js($lokasis),
                usulans: @js($usulans),
                get allLayersActive() {
                    return this.layers.length > 0 && this.activeLayerIds.length === this.layers.length;
                },
                toggleAllLayers() {
                    this.activeLayerIds = this.allLayersActive ? [] : this.layers.map(l => l.id);
                    this.renderGeoLayers();
                },
                get filteredLokasis() {
                    return this.lokasis.filter(item => {
                        const matchCat = this.activeCategories.includes(item.kategori);
                        const matchQ = !this.search || item.nama_lokasi.toLowerCase().includes(this.search.toLowerCase()) || (item.alamat_dusun || '').toLowerCase().includes(this.search.toLowerCase());
                        return matchCat && matchQ;
                    });
                },
                get filteredUsulans() {
                    if (!this.showUsulan) return [];
                    return this.usulans.filter(u => {
                        return !this.search || u.judul.toLowerCase().includes(this.search.toLowerCase()) || (u.lokasi_dusun || '').toLowerCase().includes(this.search.toLowerCase());
                    });
                },
                countByCat(cat) {
                    return this.lokasis.filter(i => i.kategori === cat).length;
                },
                init() {
                    this.$nextTick(() => {
                        this.map = L.map('publicMap').setView([{{ $wilayah->center_lat }}, {{ $wilayah->center_lng }}], {{ $wilayah->zoom_level }});

                        const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' });
                        const satelit = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { attribution: '&copy; Esri Satellite' });
                        const topo = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenTopoMap' });
                        const dark = L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', { attribution: '&copy; CARTO' });

                        osm.addTo(this.map);
                        L.control.layers({
                            'Peta Jalan': osm,
                            'Citra Satelit': satelit,
                            'Topografi': topo,
                            'Mode Gelap': dark
                        }).addTo(this.map);

                        this.geoLayerGroup = L.layerGroup().addTo(this.map);
                        this.clusterGroup = L.markerClusterGroup({ maxClusterRadius: 45 }).addTo(this.map);

                        this.renderGeoLayers(true);
                        this.renderMarkers();
                    });
                },
                renderGeoLayers(autoFit = false) {
                    if (!this.geoLayerGroup) return;
                    this.geoLayerGroup.clearLayers();
                    this.geoLayerMap = {};
                    const bounds = L.latLngBounds();

                    this.layers.forEach(lay => {
                        if (!this.activeLayerIds.map(String).includes(String(lay.id))) return;
                        if (!lay.geojson) return;

                        const gLayer = L.geoJSON(lay.geojson, {
                            style: {
                                color: lay.warna,
                                weight: 2.5,
                                fillColor: lay.warna,
                                fillOpacity: lay.opacity
                            }
                        }).bindPopup(`
                            <div style="min-width:190px;color:#0f172a;font-family:sans-serif;">
                                <span style="font-size:10px;font-weight:800;color:${lay.warna};text-transform:uppercase;">${lay.jenis_label}</span>
                                <h4 style="font-size:14px;font-weight:800;margin:2px 0;">${lay.nama_layer}</h4>
                                ${lay.deskripsi ? `<p style="font-size:11px;color:#475569;margin:4px 0 0;">${lay.deskripsi}</p>` : ''}
                            </div>
                        `);

                        gLayer.addTo(this.geoLayerGroup);
                        this.geoLayerMap[lay.id] = gLayer;
                        if (gLayer.getBounds().isValid()) bounds.extend(gLayer.getBounds());
                    });

                    if (autoFit && bounds.isValid()) {
                        this.map.fitBounds(bounds, { padding: [30, 30] });
                    }
                },
                flyToLayer(layerId) {
                    const g = this.geoLayerMap[layerId];
                    if (g && g.getBounds().isValid()) {
                        this.map.fitBounds(g.getBounds(), { padding: [40, 40], maxZoom: 17 });
                        g.openPopup();
                    }
                },
                resetView() {
                    this.renderGeoLayers(true);
                },
                renderMarkers() {
                    if (!this.clusterGroup) return;
                    this.clusterGroup.clearLayers();

                    this.filteredLokasis.forEach(item => {
                        const icon = L.divIcon({
                            className: '',
                            html: `<div style="width:32px;height:32px;border-radius:9999px;background:${item.color};border:2.5px solid #fff;box-shadow:0 4px 10px rgba(0,0,0,0.35);display:flex;align-items:center;justify-content:center;font-size:14px;">${item.icon}</div>`,
                            iconSize: [32, 32],
                            iconAnchor: [16, 16]
                        });

                        const marker = L.marker([item.lat, item.lng], { icon });
                        const html = `<div style="min-width:210px;color:#0f172a;font-family:sans-serif;">
                            <span style="font-size:10px;font-weight:700;color:${item.color};text-transform:uppercase;">${item.icon} ${item.kategori_label}</span>
                            <h4 style="font-size:14px;font-weight:800;margin:2px 0;">${item.nama_lokasi}</h4>
                            ${item.alamat_dusun ? `<p style="font-size:11px;color:#475569;margin:0 0 6px;">📍 ${item.alamat_dusun}</p>` : ''}
                            ${item.foto_url ? `<img src="${item.foto_url}" style="width:100%;height:110px;object-fit:cover;border-radius:8px;margin-bottom:6px;">` : ''}
                            ${item.deskripsi ? `<p style="font-size:11px;color:#334155;margin:0 0 8px;">${item.deskripsi}</p>` : ''}
                            <a href="https://www.google.com/maps/dir/?api=1&destination=${item.lat},${item.lng}" target="_blank"
                               style="display:inline-block;padding:5px 10px;background:#059669;color:#fff;font-size:11px;font-weight:700;border-radius:6px;text-decoration:none;">
                               🧭 Rute Google Maps ↗
                            </a>
                        </div>`;
                        marker.bindPopup(html);
                        this.clusterGroup.addLayer(marker);
                    });

                    this.filteredUsulans.forEach(u => {
                        const icon = L.divIcon({
                            className: '',
                            html: `<div style="width:32px;height:32px;border-radius:9999px;background:#f59e0b;border:2.5px solid #fef08a;box-shadow:0 4px 10px rgba(0,0,0,0.35);display:flex;align-items:center;justify-content:center;font-size:14px;">📌</div>`,
                            iconSize: [32, 32],
                            iconAnchor: [16, 16]
                        });

                        const marker = L.marker([u.lat, u.lng], { icon });
                        const html = `<div style="min-width:220px;color:#0f172a;font-family:sans-serif;">
                            <span style="font-size:10px;font-weight:800;color:#b45309;text-transform:uppercase;">📌 USULAN WARGA &bull; ${u.status_label}</span>
                            <h4 style="font-size:14px;font-weight:800;margin:2px 0;">${u.judul}</h4>
                            <p style="font-size:11px;color:#475569;margin:0 0 6px;">Pengusul: <strong>${u.pengusul}</strong> &bull; 👍 ${u.dukungan} dukungan</p>
                            ${u.foto_url ? `<img src="${u.foto_url}" style="width:100%;height:110px;object-fit:cover;border-radius:8px;margin-bottom:6px;">` : ''}
                            <p style="font-size:11px;color:#334155;margin:0 0 8px;">${u.deskripsi}</p>
                            <a href="https://www.google.com/maps/dir/?api=1&destination=${u.lat},${u.lng}" target="_blank"
                               style="display:inline-block;padding:5px 10px;background:#d97706;color:#fff;font-size:11px;font-weight:700;border-radius:6px;text-decoration:none;">
                               🧭 Lihat Titik Lokasi ↗
                            </a>
                        </div>`;
                        marker.bindPopup(html);
                        this.clusterGroup.addLayer(marker);
                    });
                },
                focusPoint(lat, lng) {
                    this.map.flyTo([lat, lng], 17, { duration: 0.8 });
                }
            };
        }
    </script>
</body>
</html>
