<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\PetaLayer;
use App\Models\PetaLokasi;
use App\Models\PetaWilayah;
use App\Models\UsulanDesa;

class PetaPublicController extends Controller
{
    public function index(string $slug)
    {
        $desa = Desa::where('slug', $slug)->orWhere('id',$slug)->firstOrFail();

        $wilayah = PetaWilayah::firstOrCreate(
            ['desa_id' => $desa->id],
            [
                'center_lat' => -2.8500000,
                'center_lng' => 108.1500000,
                'zoom_level' => 14,
                'warna_batas' => '#10b981',
            ]
        );

        $kategoris = PetaLokasi::kategoriList();$jenisLayers = PetaLayer::jenisList();

        $layers = PetaLayer::where('desa_id',$desa->id)
            ->where('is_active', true)
            ->orderByRaw("FIELD(jenis_layer, 'desa', 'dusun', 'rt', 'lahan', 'jalan', 'lainnya')")
            ->get()
            ->map(function ($l) use ($jenisLayers) {
                return [
                    'id' => $l->id,
                    'nama_layer' => $l->nama_layer,
                    'jenis_layer' => $l->jenis_layer,
                    'jenis_label' => $jenisLayers[$l->jenis_layer] ?? $l->jenis_layer,
                    'deskripsi' => $l->deskripsi,
                    'warna' => $l->warna,
                    'opacity' => (float) $l->opacity,
                    'geojson' => $l->geojson_data,
                ];
            })->values();

        $lokasis = PetaLokasi::where('desa_id',$desa->id)
            ->where('is_active', true)
            ->get()
            ->map(function ($item) use ($kategoris) {
                $kat =$kategoris[$item->kategori] ?? ['label' =>$item->kategori, 'icon' => '📍', 'color' => '#059669'];
                return [
                    'id' => $item->id,
                    'nama_lokasi' => $item->nama_lokasi,
                    'kategori' => $item->kategori,
                    'kategori_label' => $kat['label'],
                    'icon' => $kat['icon'],
                    'color' => $kat['color'],
                    'alamat_dusun' => $item->alamat_dusun,
                    'lat' => (float) $item->latitude,
                    'lng' => (float) $item->longitude,
                    'deskripsi' => $item->deskripsi,
                    'foto_url' => $item->foto ? asset('storage/' . $item->foto) : null,
                ];
            })->values();

        $usulans = UsulanDesa::where('desa_id',$desa->id)
            ->where('is_approved', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get()
            ->map(function ($u) {
                $meta = UsulanDesa::statusMeta($u->status);
                return [
                    'id' => $u->id,
                    'kode' => $u->kode_usulan,
                    'judul' => $u->judul,
                    'kategori' => $u->kategori,
                    'pengusul' => $u->nama_publik,
                    'lokasi_dusun' => $u->lokasi_dusun,
                    'status_label' => $meta['label'],
                    'dukungan' => $u->jumlah_dukungan,
                    'deskripsi' => $u->deskripsi,
                    'lat' => (float) $u->latitude,
                    'lng' => (float) $u->longitude,
                    'foto_url' => $u->foto_pendukung ? asset('storage/' . $u->foto_pendukung) : null,
                ];
            })->values();

        return view('public.peta.index', compact('desa', 'wilayah', 'kategoris', 'layers', 'lokasis', 'usulans'));
    }
}
