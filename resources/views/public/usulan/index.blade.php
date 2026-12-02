<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Partisipasi Warga - {{ $desa->nama_desa }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-950 text-slate-100 antialiased min-h-screen">
    @php
        $headerColor = $desa->header_color ?? '#047857';
        $accentColor = $desa->accent_color ?? '#10b981';
        $slugDesa = $desa->slug ?? $desa->id;
    @endphp

    <div class="max-w-6xl mx-auto py-8 px-4"
         x-data="{
            modalUsul: false,
            usulScrolled: false,
            usulCountdown: 5,
            usulChecked: false,
            usulTimer: null,

            dukungTarget: null,
            dukungScrolled: false,
            dukungCountdown: 5,
            dukungChecked: false,
            dukungTimer: null,

                        usulLat: '',
            usulLng: '',
            usulMiniMap: null,
            usulMiniMarker: null,
            initUsulMap() {
                this.$nextTick(() => {
                    const cLat = {{ $wilayahPeta->center_lat ?? -2.85 }};
                    const cLng = {{ $wilayahPeta->center_lng ?? 108.15 }};
                    if (!this.usulMiniMap) {
                        this.usulMiniMap = L.map('usulMiniMap').setView([cLat, cLng], {{ $wilayahPeta->zoom_level ?? 14 }});
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '&copy; OpenStreetMap'
                        }).addTo(this.usulMiniMap);

                        this.usulMiniMap.on('click', (e) => {
                            this.usulLat = e.latlng.lat.toFixed(7);
                            this.usulLng = e.latlng.lng.toFixed(7);
                            if (this.usulMiniMarker) {
                                this.usulMiniMarker.setLatLng(e.latlng);
                            } else {
                                this.usulMiniMarker = L.marker(e.latlng).addTo(this.usulMiniMap);
                            }
                        });
                    }
                    setTimeout(() => this.usulMiniMap.invalidateSize(), 250);
                });
            },
            openUsulModal() {
                this.initUsulMap();
                this.modalUsul = true;
                this.usulScrolled = false;
                this.usulCountdown = 5;
                this.usulChecked = false;
                clearInterval(this.usulTimer);
                this.usulTimer = setInterval(() => {
                    if (this.usulCountdown > 0) {
                        this.usulCountdown--;
                    } else {
                        clearInterval(this.usulTimer);
                    }
                }, 1000);
            },
            closeUsulModal() {
                this.modalUsul = false;
                clearInterval(this.usulTimer);
            },
            checkUsulScroll(el) {
                if (el.scrollTop + el.clientHeight >= el.scrollHeight - 8) {
                    this.usulScrolled = true;
                }
            },
            get canSubmitUsul() {
                return this.usulScrolled && this.usulCountdown === 0 && this.usulChecked;
            },

            openDukungModal(item) {
                this.dukungTarget = item;
                this.dukungScrolled = false;
                this.dukungCountdown = 5;
                this.dukungChecked = false;
                clearInterval(this.dukungTimer);
                this.dukungTimer = setInterval(() => {
                    if (this.dukungCountdown > 0) {
                        this.dukungCountdown--;
                    } else {
                        clearInterval(this.dukungTimer);
                    }
                }, 1000);
            },
            closeDukungModal() {
                this.dukungTarget = null;
                clearInterval(this.dukungTimer);
            },
            checkDukungScroll(el) {
                if (el.scrollTop + el.clientHeight >= el.scrollHeight - 8) {
                    this.dukungScrolled = true;
                }
            },
            get canSubmitDukung() {
                return this.dukungScrolled && this.dukungCountdown === 0 && this.dukungChecked;
            }
         }">

        <!-- Hero Banner -->
        <div style="background: linear-gradient(135deg, {{ $headerColor }}, {{ $accentColor }});"
             class="rounded-3xl p-6 sm:p-8 text-white mb-6 shadow-xl flex flex-col md:flex-row md:items-center md:justify-between gap-5">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-widest opacity-90 flex items-center gap-1.5">
                    👥 PARTISIPASI WARGA &bull; {{ strtoupper($desa->nama_desa) }}
                </p>
                <h1 class="text-2xl sm:text-3xl font-black mt-1">
                    Ruang Partisipasi Warga
                </h1>
                <p class="text-xs sm:text-sm opacity-95 mt-1.5 max-w-2xl leading-relaxed">
                    Punya ide untuk kemajuan {{ $desa->nama_desa }}? Sampaikan usulan pembangunan, dukung usulan warga lain, dan pantau tindak lanjutnya hingga selesai.
                </p>
            </div>
            <button type="button" @click="openUsulModal()"
                    class="shrink-0 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-white text-emerald-900 hover:bg-emerald-50 text-xs font-black shadow-md transition cursor-pointer">
                ✈️ Kirim Usulan Warga
            </button>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 rounded-2xl bg-emerald-950/90 border border-emerald-500/40 text-emerald-200 text-xs font-semibold">
                ✅ {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 rounded-2xl bg-rose-950/90 border border-rose-500/40 text-rose-200 text-xs font-semibold">
                ⚠️ {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 p-4 rounded-2xl bg-rose-950/90 border border-rose-500/40 text-rose-200 text-xs">
                <p class="font-bold mb-1">Periksa kembali data Anda:</p>
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 4 Kartu Ringkasan -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="rounded-2xl bg-slate-900 border border-slate-800 p-5">
                <p class="text-xs text-slate-400">Usulan tayang</p>
                <p class="text-2xl font-black text-white mt-1">{{ $stats['tayang'] }}</p>
            </div>
            <div class="rounded-2xl bg-slate-900 border border-slate-800 p-5">
                <p class="text-xs text-slate-400">Total dukungan</p>
                <p class="text-2xl font-black text-white mt-1">{{ $stats['dukungan'] }}</p>
            </div>
            <div class="rounded-2xl bg-slate-900 border border-slate-800 p-5">
                <p class="text-xs text-slate-400">Direncanakan / dikerjakan</p>
                <p class="text-2xl font-black text-white mt-1">{{ $stats['direncanakan'] }}</p>
            </div>
            <div class="rounded-2xl bg-slate-900 border border-slate-800 p-5">
                <p class="text-xs text-slate-400">Selesai</p>
                <p class="text-2xl font-black text-white mt-1">{{ $stats['selesai'] }}</p>
            </div>
        </div>

        <!-- Alur 6 Tahap -->
        <div class="rounded-3xl bg-emerald-950/30 border border-emerald-800/40 p-5 sm:p-6 mb-8">
            <p class="text-xs font-bold text-emerald-300 flex items-center gap-2 mb-4">
                💡 Bagaimana usulan Anda diproses
            </p>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-3.5">
                    <span class="text-[11px] font-bold text-slate-500">1</span>
                    <p class="text-xs font-bold text-white mt-1">Kirim usulan</p>
                    <p class="text-[11px] text-slate-400 mt-1">Isi form identitas & detail usulan</p>
                </div>
                <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-3.5">
                    <span class="text-[11px] font-bold text-slate-500">2</span>
                    <p class="text-xs font-bold text-emerald-400 mt-1">👍 Diterima</p>
                    <p class="text-[11px] text-slate-400 mt-1">Lolos moderasi & tayang publik</p>
                </div>
                <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-3.5">
                    <span class="text-[11px] font-bold text-slate-500">3</span>
                    <p class="text-xs font-bold text-sky-400 mt-1">💬 Dibahas di Musdes</p>
                    <p class="text-[11px] text-slate-400 mt-1">Bahan pertimbangan musyawarah</p>
                </div>
                <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-3.5">
                    <span class="text-[11px] font-bold text-slate-500">4</span>
                    <p class="text-xs font-bold text-amber-400 mt-1">📑 Masuk Rencana (RKPDes)</p>
                    <p class="text-[11px] text-slate-400 mt-1">Ditetapkan dalam rencana kerja</p>
                </div>
                <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-3.5">
                    <span class="text-[11px] font-bold text-slate-500">5</span>
                    <p class="text-xs font-bold text-orange-400 mt-1">🛠️ Sedang Dikerjakan</p>
                    <p class="text-[11px] text-slate-400 mt-1">Tahap realisasi pelaksanaan</p>
                </div>
                <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-3.5">
                    <span class="text-[11px] font-bold text-slate-500">6</span>
                    <p class="text-xs font-bold text-emerald-400 mt-1">✅ Selesai</p>
                    <p class="text-[11px] text-slate-400 mt-1">Usulan telah tuntas direalisasikan</p>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-4">
                Setiap usulan diperiksa admin desa sebelum tayang. Usulan dengan dukungan terbanyak menjadi bahan pertimbangan prioritas di Musyawarah Desa.
            </p>
        </div>

        <!-- Header Daftar Usulan & Filter -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <h2 class="text-lg font-black text-white">Usulan Warga</h2>
            <div class="inline-flex rounded-xl bg-slate-900 border border-slate-800 p-1 w-fit">
                <a href="{{ request()->fullUrlWithQuery(['sort' => 'terbanyak']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $sort !== 'terbaru' ? 'bg-emerald-600 text-white' : 'text-slate-400 hover:text-white' }}">
                    Dukungan terbanyak
                </a>
                <a href="{{ request()->fullUrlWithQuery(['sort' => 'terbaru']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $sort === 'terbaru' ? 'bg-emerald-600 text-white' : 'text-slate-400 hover:text-white' }}">
                    Terbaru
                </a>
            </div>
        </div>

        <form method="GET" class="rounded-2xl bg-slate-900 border border-slate-800 p-3 mb-6 flex flex-col md:flex-row gap-3">
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="🔍 Cari usulan atau lokasi dusun..."
                   class="flex-1 rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2 text-xs text-slate-100 focus:border-emerald-500 focus:outline-none">
            <select name="kategori" onchange="this.form.submit()"
                    class="rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2 text-xs text-slate-200">
                <option value="">Semua kategori</option>
                @foreach($kategoris as $kat)
                    <option value="{{ $kat }}" @selected(request('kategori') === $kat)>{{ $kat }}</option>
                @endforeach
            </select>
            <select name="status" onchange="this.form.submit()"
                    class="rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2 text-xs text-slate-200">
                <option value="">Semua status</option>
                <option value="diterima" @selected(request('status') === 'diterima')>Diterima</option>
                <option value="musdes" @selected(request('status') === 'musdes')>Dibahas di Musdes</option>
                <option value="rkpdes" @selected(request('status') === 'rkpdes')>Masuk RKPDes</option>
                <option value="dikerjakan" @selected(request('status') === 'dikerjakan')>Sedang Dikerjakan</option>
                <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
            </select>
        </form>

        <!-- Daftar Kartu Usulan -->
        @if($usulans->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($usulans as $u)
                    @php $meta = \App\Models\UsulanDesa::statusMeta($u->status); @endphp
                    <div class="rounded-2xl bg-slate-900 border border-slate-800 p-5 flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-slate-800 text-emerald-400">
                                    {{ $u->kategori }}
                                </span>
                                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full {{ $meta['badge'] }}">
                                    {{ $meta['label'] }}
                                </span>
                            </div>

                            <h3 class="text-base font-black text-white leading-snug">{{ $u->judul }}</h3>
                            <p class="text-[11px] text-slate-400 mt-1">
                                Pengusul: <strong class="text-slate-300">{{ $u->nama_publik }}</strong> &bull; Lokasi Usulan: {{ $u->lokasi_dusun }} &bull; {{ $u->created_at->diffForHumans() }}
                            </p>

                            <p class="text-xs text-slate-300 mt-3 leading-relaxed whitespace-pre-line">{{ $u->deskripsi }}</p>

                            @if($u->foto_pendukung)
                                <div class="mt-3">
                                    <a href="{{ asset('storage/' . $u->foto_pendukung) }}" target="_blank"
                                       class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-400 hover:underline">
                                        🖼️ Lihat Foto Lokasi/Pendukung ↗
                                    </a>
                                </div>
                            @endif

                            @if($u->tanggapan_desa)
                                <div class="mt-3 p-3 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-300">
                                    <span class="text-[10px] font-bold uppercase text-emerald-400 block mb-0.5">Tanggapan Pemerintah Desa:</span>
                                    {{ $u->tanggapan_desa }}
                                </div>
                            @endif
                        </div>

                        <div class="pt-3 border-t border-slate-800 flex items-center justify-between">
                            <div class="text-xs text-slate-400">
                                <strong class="text-base font-black text-white">{{ $u->jumlah_dukungan }}</strong> dukungan warga
                            </div>
                            <button type="button"
                                    @click="openDukungModal({ id: {{ $u->id }}, judul: @js($u->judul) })"
                                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition cursor-pointer">
                                👍 Dukung Usulan Ini
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6">{{ $usulans->links() }}</div>
        @else
            <div class="rounded-3xl bg-slate-900/60 border border-dashed border-slate-800 py-16 px-4 text-center">
                <div class="text-3xl mb-2">💡</div>
                <p class="text-sm font-bold text-white">Belum ada usulan yang tayang.</p>
                <p class="text-xs text-slate-400 mt-1">Jadilah yang pertama menyampaikan usulan untuk desa.</p>
                <button type="button" @click="openUsulModal()"
                        class="mt-4 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer">
                    + Tulis Usulan Sekarang
                </button>
            </div>
        @endif

        <!-- MODAL KIRIM USULAN BARU (DENGAN PERSETUJUAN EKSPLISIT UU PDP) -->
        <div x-show="modalUsul" style="display: none;"
             class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto">
            <div @click.away="closeUsulModal()"
                 class="w-full max-w-xl bg-slate-900 border border-slate-700 rounded-3xl p-6 shadow-2xl my-6 max-h-[92vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-4">
                    <h3 class="text-base font-black text-white">Kirim Usulan Pembangunan / Kegiatan</h3>
                    <button type="button" @click="closeUsulModal()" class="text-xs font-bold text-slate-400 hover:text-white">✕ Tutup</button>
                </div>

                <form action="{{ route('public.usulan.store', $slugDesa) }}" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">Nama Lengkap *</label>
                            <input type="text" name="nama_pengusul" required placeholder="Sesuai KTP"
                                   class="w-full rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-xs text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">NIK (16 digit) *</label>
                            <input type="text" name="nik" maxlength="16" minlength="16" required placeholder="1906xxxxxxxxxxxx"
                                   class="w-full rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-xs text-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">No. HP / WhatsApp *</label>
                            <input type="text" name="no_hp" required placeholder="0812xxxxxxxx"
                                   class="w-full rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-xs text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">Lokasi / Dusun / RT *</label>
                            <input type="text" name="lokasi_dusun" required placeholder="Contoh: Dusun I RT 003"
                                   class="w-full rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-xs text-white">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Kategori Usulan *</label>
                        <select name="kategori" required class="w-full rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-xs text-white">
                            @foreach($kategoris as $kat)
                                <option value="{{ $kat }}">{{ $kat }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Judul Usulan *</label>
                        <input type="text" name="judul" required placeholder="Contoh: Perbaikan Drainase Jalan Utama Dusun II"
                               class="w-full rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-xs text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Uraian & Alasan Urgensi Usulan *</label>
                        <textarea name="deskripsi" rows="3" required placeholder="Jelaskan kondisi saat ini dan manfaat usulan bagi warga..."
                                  class="w-full rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-xs text-white"></textarea>
                    </div>

                                        <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold text-slate-300">Tandai Titik Lokasi di Peta (Opsional)</label>
                            <span class="text-[10px] text-emerald-400" x-show="usulLat" x-text="'📍 ' + usulLat + ', ' + usulLng"></span>
                        </div>
                        <p class="text-[10px] text-slate-400 mb-1.5">Ketuk peta untuk menandai titik lokasi usulan agar tampil di Peta Interaktif Desa.</p>
                        <div id="usulMiniMap" class="w-full h-40 rounded-xl border border-slate-700 z-10"></div>
                        <input type="hidden" name="latitude" x-model="usulLat">
                        <input type="hidden" name="longitude" x-model="usulLng">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Foto Kondisi Lapangan (Opsional, Maks. 2MB)</label>
                        <input type="file" name="foto_pendukung" accept=".jpg,.jpeg,.png"
                               class="w-full text-xs text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-900 file:text-emerald-200">
                    </div>

                    <!-- KOTAK PERSETUJUAN EKSPLISIT UU PDP -->
                    <div class="rounded-2xl bg-slate-950 border border-amber-500/40 p-3.5 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-black uppercase tracking-wider text-amber-400">
                                🛡️ Pemberitahuan & Persetujuan Data Pribadi (UU PDP)
                            </span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                  :class="(usulScrolled && usulCountdown === 0) ? 'bg-emerald-900/80 text-emerald-300' : 'bg-amber-900/60 text-amber-300'">
                                <template x-if="!usulScrolled || usulCountdown > 0">
                                    <span x-text="(!usulScrolled ? 'Scroll ke bawah' : 'Siap') + (usulCountdown > 0 ? ' (' + usulCountdown + 'd)' : '')"></span>
                                </template>
                                <template x-if="usulScrolled && usulCountdown === 0">
                                    <span>✓ Syarat baca terpenuhi</span>
                                </template>
                            </span>
                        </div>

                        <div @scroll="checkUsulScroll($event.target)"
                             class="max-h-32 overflow-y-auto rounded-xl bg-slate-900/90 border border-slate-800 p-3 text-[11px] text-slate-300 leading-relaxed space-y-2 pr-2">
                            <p>
                                Sesuai <strong>Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP)</strong>, Pemerintah {{ str_starts_with(strtolower(trim($desa->nama_desa)), "desa ") ? $desa->nama_desa : "Desa " . $desa->nama_desa }} selaku Pengendali Data Pribadi menyampaikan informasi berikut:
                            </p>
                            <ol class="list-decimal pl-4 space-y-1 text-slate-400">
                                <li><strong>Jenis Data yang Dikumpulkan:</strong> Nama Lengkap, Nomor Induk Kependudukan (NIK), Nomor HP/WhatsApp, Alamat Dusun/RT, serta uraian dan foto usulan.</li>
                                <li><strong>Tujuan Pemrosesan:</strong> Verifikasi keabsahan identitas warga pengusul, mencegah duplikasi atau penyalahgunaan partisipasi, serta tindak lanjut pembahasan dalam Musyawarah Desa (Musdes) dan penyusunan RKPDes.</li>
                                <li><strong>Kerahasiaan & Penayangan:</strong> Data sensitif seperti <strong>NIK dan Nomor HP/WhatsApp tidak akan ditampilkan ke publik</strong> dan hanya dapat diakses oleh operator resmi Pemerintah {{ str_starts_with(strtolower(trim($desa->nama_desa)), "desa ") ? $desa->nama_desa : "Desa " . $desa->nama_desa }}. Hanya inisial tersamar pengusul (contoh: Jef*** Sia***), titik lokasi usulan, serta isi usulan yang ditayangkan setelah lolos moderasi.</li>
                                <li><strong>Hak Subjek Data:</strong> Anda berhak meminta informasi, pembaruan, atau penghapusan data pribadi Anda melalui kantor Pemerintah {{ str_starts_with(strtolower(trim($desa->nama_desa)), "desa ") ? $desa->nama_desa : "Desa " . $desa->nama_desa }}.</li>
                            </ol>
                            <p class="text-emerald-400 font-semibold pt-1">
                                — Akhir pernyataan pemberitahuan data pribadi —
                            </p>
                        </div>

                        <label class="flex items-start gap-2.5 text-[11px] leading-snug select-none"
                               :class="(usulScrolled && usulCountdown === 0) ? 'text-slate-200 cursor-pointer' : 'text-slate-500 cursor-not-allowed'">
                            <input type="checkbox" name="pdp_consent" value="1"
                                   x-model="usulChecked"
                                   :disabled="!usulScrolled || usulCountdown > 0"
                                   class="mt-0.5 rounded border-slate-600 bg-slate-900 text-emerald-500 focus:ring-emerald-500 disabled:opacity-40">
                            <span>
                                Saya telah membaca seluruh pemberitahuan di atas dan memberikan <strong>persetujuan eksplisit</strong> kepada Pemerintah {{ str_starts_with(strtolower(trim($desa->nama_desa)), "desa ") ? $desa->nama_desa : "Desa " . $desa->nama_desa }} untuk memproses data pribadi saya sesuai tujuan tersebut.
                            </span>
                        </label>
                    </div>

                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="closeUsulModal()"
                                class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold">
                            Batal
                        </button>
                        <button type="submit"
                                :disabled="!canSubmitUsul"
                                :class="canSubmitUsul ? 'bg-emerald-600 hover:bg-emerald-500 text-white cursor-pointer' : 'bg-slate-700 text-slate-400 cursor-not-allowed opacity-60'"
                                class="px-5 py-2 rounded-xl text-xs font-bold transition">
                            <span x-text="usulCountdown > 0 ? 'Tunggu ' + usulCountdown + ' detik...' : (!usulScrolled ? 'Scroll Persetujuan Dulu' : '✈️ Kirim Usulan')"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL DUKUNG USULAN (DENGAN PERSETUJUAN EKSPLISIT UU PDP) -->
        <template x-if="dukungTarget">
            <div class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto">
                <div @click.away="closeDukungModal()"
                     class="w-full max-w-md bg-slate-900 border border-slate-700 rounded-3xl p-6 shadow-2xl my-6">
                    <h3 class="text-base font-black text-white">Dukung Usulan Warga</h3>
                    <p class="text-xs text-emerald-400 font-semibold mt-1" x-text="dukungTarget.judul"></p>
                    <p class="text-[11px] text-slate-400 mt-1">1 NIK hanya dapat memberikan 1 kali dukungan pada usulan yang sama.</p>

                    <form :action="'{{ url('/usulan/' . $slugDesa) }}/' + dukungTarget.id + '/dukung'" method="POST" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">Nama Lengkap *</label>
                            <input type="text" name="nama_pendukung" required placeholder="Nama sesuai KTP"
                                   class="w-full rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-xs text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">NIK (16 digit) *</label>
                            <input type="text" name="nik" maxlength="16" minlength="16" required placeholder="1906xxxxxxxxxxxx"
                                   class="w-full rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-xs text-white">
                        </div>

                        <!-- KOTAK PERSETUJUAN EKSPLISIT UU PDP (DUKUNGAN) -->
                        <div class="rounded-2xl bg-slate-950 border border-amber-500/40 p-3 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-black uppercase text-amber-400">
                                    🛡️ Persetujuan Data Pribadi (UU PDP)
                                </span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                      :class="(dukungScrolled && dukungCountdown === 0) ? 'bg-emerald-900/80 text-emerald-300' : 'bg-amber-900/60 text-amber-300'">
                                    <span x-text="(!dukungScrolled ? 'Scroll ke bawah' : '✓') + (dukungCountdown > 0 ? ' (' + dukungCountdown + 'd)' : '')"></span>
                                </span>
                            </div>

                            <div @scroll="checkDukungScroll($event.target)"
                                 class="max-h-24 overflow-y-auto rounded-xl bg-slate-900/90 border border-slate-800 p-2.5 text-[11px] text-slate-400 leading-relaxed space-y-1.5">
                                <p>
                                    Sesuai <strong>UU No. 27 Tahun 2022 (UU PDP)</strong>, Nama dan NIK Anda digunakan oleh Pemerintah {{ str_starts_with(strtolower(trim($desa->nama_desa)), "desa ") ? $desa->nama_desa : "Desa " . $desa->nama_desa }} semata-mata untuk memvalidasi keabsahan dukungan warga (1 NIK = 1 dukungan) dan tidak dipublikasikan ke umum.
                                </p>
                                <p class="text-emerald-400 font-semibold">
                                    — Akhir pernyataan persetujuan —
                                </p>
                            </div>

                            <label class="flex items-start gap-2 text-[11px] leading-snug select-none"
                                   :class="(dukungScrolled && dukungCountdown === 0) ? 'text-slate-200 cursor-pointer' : 'text-slate-500 cursor-not-allowed'">
                                <input type="checkbox" name="pdp_consent" value="1"
                                       x-model="dukungChecked"
                                       :disabled="!dukungScrolled || dukungCountdown > 0"
                                       class="mt-0.5 rounded border-slate-600 bg-slate-900 text-emerald-500 disabled:opacity-40">
                                <span>
                                    Saya telah membaca pernyataan di atas dan menyetujui pemrosesan data pribadi saya untuk validasi dukungan usulan ini.
                                </span>
                            </label>
                        </div>

                        <div class="pt-2 flex justify-end gap-2">
                            <button type="button" @click="closeDukungModal()"
                                    class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold">
                                Batal
                            </button>
                            <button type="submit"
                                    :disabled="!canSubmitDukung"
                                    :class="canSubmitDukung ? 'bg-emerald-600 hover:bg-emerald-500 text-white cursor-pointer' : 'bg-slate-700 text-slate-400 cursor-not-allowed opacity-60'"
                                    class="px-5 py-2 rounded-xl text-xs font-bold transition">
                                <span x-text="dukungCountdown > 0 ? 'Tunggu ' + dukungCountdown + ' detik...' : (!dukungScrolled ? 'Scroll Persetujuan Dulu' : '👍 Konfirmasi Dukungan')"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
    </div>
</body>
</html>
