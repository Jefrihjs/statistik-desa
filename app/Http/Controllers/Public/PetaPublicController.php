<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\PetaLokasi;
use App\Models\PetaWilayah;
use App\Models\UsulanDesa;

class PetaPublicController extends Controller
{
    public function index(string $slug)
    {
        $desa = Desa::where('slug', $slug)->orWhere('id', $slug)->firstOrFail();

        $wilayah = PetaWilayah::firstOrCreate(
            ['desa_id' => $desa->id],
            [
                'center_lat' => -2.8500000,
                'center_lng' => 108.1500000,
                'zoom_level' => 14,
                'warna_batas' => '#10b981',
            ]
        );

        $kategoris = PetaLokasi::kategoriList();

        $lokasis = PetaLokasi::where('desa_id', $desa->id)
            ->where('is_active', true)
            ->get()
            ->map(function ($item) use ($kategoris) {
                $kat = $kategoris[$item->kategori] ?? ['label' => $item->kategori, 'icon' => '📍', 'color' => '#059669'];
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

        // Integrasi otomatis titik lokasi dari Usulan Desa yang sudah disetujui tayang
        $usulans = UsulanDesa::where('desa_id', $desa->id)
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

        return view('public.peta.index', compact('desa', 'wilayah', 'kategoris', 'lokasis', 'usulans'));
    }
}
