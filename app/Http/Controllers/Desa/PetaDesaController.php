<?php

namespace App\Http\Controllers\Desa;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\PetaLayer;
use App\Models\PetaLokasi;
use App\Models\PetaWilayah;
use App\Models\UsulanDesa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PetaDesaController extends Controller
{
    private function getDesa(): Desa
    {
        abort_unless((bool) auth()->user()->is_peta_active, 403, 'Modul Peta Interaktif Desa belum diaktifkan oleh admin kabupaten.');
        return auth()->user()->desa ?? Desa::findOrFail(auth()->user()->desa_id);
    }

    public function index()
    {
        $desa =$this->getDesa();

        $wilayah = PetaWilayah::firstOrCreate(
            ['desa_id' => $desa->id],
            [
                'center_lat' => -2.8500000,
                'center_lng' => 108.1500000,
                'zoom_level' => 14,
                'warna_batas' => '#10b981',
            ]
        );

        $lokasis = PetaLokasi::where('desa_id', $desa->id)->latest()->get();$kategoris = PetaLokasi::kategoriList();

        $layers = PetaLayer::where('desa_id', $desa->id)->latest()->get();$jenisLayers = PetaLayer::jenisList();

        $jumlahUsulanBerkoordinat = UsulanDesa::where('desa_id',$desa->id)
            ->where('is_approved', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->count();

        return view('desa.peta.index', compact(
            'desa', 'wilayah', 'lokasis', 'kategoris', 'layers', 'jenisLayers', 'jumlahUsulanBerkoordinat'
        ));
    }

    public function updateWilayah(Request $request)
    {
        $desa =$this->getDesa();
        $wilayah = PetaWilayah::firstOrCreate(['desa_id' =>$desa->id]);

        $validated =$request->validate([
            'center_lat' => 'required|numeric|between:-90,90',
            'center_lng' => 'required|numeric|between:-180,180',
            'zoom_level' => 'required|integer|min:10|max:19',
        ]);

        $wilayah->update($validated);

        return back()->with('success', 'Titik pusat & zoom bawaan peta berhasil disimpan.');
    }

    public function storeLayer(Request $request)
    {
        $desa =$this->getDesa();

        $validated =$request->validate([
            'nama_layer' => 'required|string|max:255',
            'jenis_layer' => 'required|string|max:50',
            'deskripsi' => 'nullable|string|max:1000',
            'warna' => 'required|string|max:20',
            'opacity' => 'required|numeric|min:0.05|max:0.9',
            'geojson_text' => 'nullable|string',
            'geojson_file' => 'nullable|file|max:5120',
        ]);

        $rawJson = null;
        if ($request->hasFile('geojson_file')) {
            $rawJson = file_get_contents($request->file('geojson_file')->getRealPath());
        } elseif (!empty($validated['geojson_text'])) {
            $rawJson =$validated['geojson_text'];
        }

        if (!$rawJson) {
            return back()->withErrors(['geojson_text' => 'Silakan gambar poligon batas wilayah pada peta atau unggah file .geojson terlebih dahulu.']);
        }

        $decoded = json_decode($rawJson, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            return back()->withErrors(['geojson_text' => 'Format GeoJSON tidak valid. Pastikan file atau gambar poligon sudah benar.']);
        }

        // Normalisasi jika yang dikirim adalah single Feature agar selalu berbentuk FeatureCollection
        if (($decoded['type'] ?? '') === 'Feature') {$decoded = [
                'type' => 'FeatureCollection',
                'features' => [$decoded],
            ];
        }

        PetaLayer::create([
            'desa_id' => $desa->id,
            'nama_layer' => $validated['nama_layer'],
            'jenis_layer' => $validated['jenis_layer'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'geojson_data' => $decoded,
            'warna' => $validated['warna'],
            'opacity' => $validated['opacity'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Layer wilayah "' . $validated['nama_layer'] . '" berhasil disimpan.');
    }


    public function updateLayer(Request $request, $id)
    {
        $desa = $this->getDesa();
        $layer = PetaLayer::where('desa_id', $desa->id)->findOrFail($id);

        $validated = $request->validate([
            'nama_layer' => 'required|string|max:255',
            'jenis_layer' => 'required|string|max:50',
            'deskripsi' => 'nullable|string|max:1000',
            'warna' => 'required|string|max:20',
            'opacity' => 'required|numeric|min:0.05|max:0.9',
            'geojson_text' => 'nullable|string',
            'geojson_file' => 'nullable|file|max:5120',
        ]);

        $dataUpdate = [
            'nama_layer' => $validated['nama_layer'],
            'jenis_layer' => $validated['jenis_layer'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'warna' => $validated['warna'],
            'opacity' => $validated['opacity'],
        ];

        $rawJson = null;
        if ($request->hasFile('geojson_file')) {
            $rawJson = file_get_contents($request->file('geojson_file')->getRealPath());
        } elseif (!empty($validated['geojson_text'])) {
            $rawJson = $validated['geojson_text'];
        }

        if ($rawJson) {
            $decoded = json_decode($rawJson, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                return back()->withErrors(['geojson_text' => 'Format GeoJSON tidak valid.']);
            }
            if (($decoded['type'] ?? '') === 'Feature') {
                $decoded = [
                    'type' => 'FeatureCollection',
                    'features' => [$decoded],
                ];
            }
            $dataUpdate['geojson_data'] = $decoded;
        }

        $layer->update($dataUpdate);

        return back()->with('success', 'Layer wilayah "' . $validated['nama_layer'] . '" berhasil diperbarui.');
    }

    public function toggleLayer($id)
    {
        $desa = $this->getDesa();$layer = PetaLayer::where('desa_id', $desa->id)->findOrFail($id);
        $layer->update(['is_active' => !$layer->is_active]);

        return back()->with('success', 'Status tampil layer wilayah diperbarui.');
    }

    public function destroyLayer($id)
    {
        $desa =$this->getDesa();
        $layer = PetaLayer::where('desa_id',$desa->id)->findOrFail($id);$layer->delete();

        return back()->with('success', 'Layer wilayah berhasil dihapus.');
    }

    public function storeLokasi(Request $request)
    {
        $desa =$this->getDesa();

        $validated =$request->validate([
            'nama_lokasi' => 'required|string|max:255',
            'kategori' => 'required|string|max:50',
            'alamat_dusun' => 'nullable|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'deskripsi' => 'nullable|string|max:2000',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('foto')) {$validated['foto'] = $request->file('foto')->store('peta-lokasi/' .$desa->id, 'public');
        }

        $validated['desa_id'] =$desa->id;
        PetaLokasi::create($validated);

        return back()->with('success', 'Titik lokasi "' . $validated['nama_lokasi'] . '" berhasil ditambahkan ke peta.');
    }

    public function updateLokasi(Request $request,$id)
    {
        $desa = $this->getDesa();$lokasi = PetaLokasi::where('desa_id', $desa->id)->findOrFail($id);

        $validated =$request->validate([
            'nama_lokasi' => 'required|string|max:255',
            'kategori' => 'required|string|max:50',
            'alamat_dusun' => 'nullable|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'deskripsi' => 'nullable|string|max:2000',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            if ($lokasi->foto && Storage::disk('public')->exists($lokasi->foto)) {
                Storage::disk('public')->delete($lokasi->foto);
            }
            $validated['foto'] = $request->file('foto')->store('peta-lokasi/' .$desa->id, 'public');
        }

        $lokasi->update($validated);

        return back()->with('success', 'Titik lokasi berhasil diperbarui.');
    }

    public function toggleLokasi($id)
    {
        $desa = $this->getDesa();$lokasi = PetaLokasi::where('desa_id', $desa->id)->findOrFail($id);
        $lokasi->update(['is_active' => !$lokasi->is_active]);

        return back()->with('success', 'Status tampil titik lokasi diperbarui.');
    }

    public function destroyLokasi($id)
    {
        $desa = $this->getDesa();$lokasi = PetaLokasi::where('desa_id', $desa->id)->findOrFail($id);
        if ($lokasi->foto && Storage::disk('public')->exists($lokasi->foto)) {
            Storage::disk('public')->delete($lokasi->foto);
        }
        $lokasi->delete();

        return back()->with('success', 'Titik lokasi berhasil dihapus.');
    }
}
