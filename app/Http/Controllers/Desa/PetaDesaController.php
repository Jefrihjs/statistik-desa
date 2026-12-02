<?php

namespace App\Http\Controllers\Desa;

use App\Http\Controllers\Controller;
use App\Models\Desa;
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
        $desa = $this->getDesa();

        $wilayah = PetaWilayah::firstOrCreate(
            ['desa_id' => $desa->id],
            [
                'center_lat' => -2.8500000,
                'center_lng' => 108.1500000,
                'zoom_level' => 14,
                'warna_batas' => '#10b981',
            ]
        );

        $lokasis = PetaLokasi::where('desa_id', $desa->id)->latest()->get();
        $kategoris = PetaLokasi::kategoriList();

        $jumlahUsulanBerkoordinat = UsulanDesa::where('desa_id', $desa->id)
            ->where('is_approved', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->count();

        return view('desa.peta.index', compact('desa', 'wilayah', 'lokasis', 'kategoris', 'jumlahUsulanBerkoordinat'));
    }

    public function updateWilayah(Request $request)
    {
        $desa = $this->getDesa();
        $wilayah = PetaWilayah::firstOrCreate(['desa_id' => $desa->id]);

        $validated = $request->validate([
            'center_lat' => 'required|numeric|between:-90,90',
            'center_lng' => 'required|numeric|between:-180,180',
            'zoom_level' => 'required|integer|min:10|max:19',
            'warna_batas' => 'required|string|max:20',
            'geojson_file' => 'nullable|file|max:5120',
        ]);

        if ($request->hasFile('geojson_file')) {
            $ext = strtolower($request->file('geojson_file')->getClientOriginalExtension());
            if (!in_array($ext, ['geojson', 'json'])) {
                return back()->withErrors(['geojson_file' => 'File batas wilayah harus berformat .geojson atau .json']);
            }
            if ($wilayah->geojson_path && Storage::disk('public')->exists($wilayah->geojson_path)) {
                Storage::disk('public')->delete($wilayah->geojson_path);
            }
            $validated['geojson_path'] = $request->file('geojson_file')->store('peta-geojson/' . $desa->id, 'public');
        }

        $wilayah->update($validated);

        return back()->with('success', 'Pengaturan pusat peta & batas wilayah berhasil disimpan.');
    }

    public function storeLokasi(Request $request)
    {
        $desa = $this->getDesa();

        $validated = $request->validate([
            'nama_lokasi' => 'required|string|max:255',
            'kategori' => 'required|string|max:50',
            'alamat_dusun' => 'nullable|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'deskripsi' => 'nullable|string|max:2000',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('peta-lokasi/' . $desa->id, 'public');
        }

        $validated['desa_id'] = $desa->id;
        PetaLokasi::create($validated);

        return back()->with('success', 'Titik lokasi "' . $validated['nama_lokasi'] . '" berhasil ditambahkan ke peta.');
    }

    public function updateLokasi(Request $request, $id)
    {
        $desa = $this->getDesa();
        $lokasi = PetaLokasi::where('desa_id', $desa->id)->findOrFail($id);

        $validated = $request->validate([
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
            $validated['foto'] = $request->file('foto')->store('peta-lokasi/' . $desa->id, 'public');
        }

        $lokasi->update($validated);

        return back()->with('success', 'Titik lokasi berhasil diperbarui.');
    }

    public function toggleLokasi($id)
    {
        $desa = $this->getDesa();
        $lokasi = PetaLokasi::where('desa_id', $desa->id)->findOrFail($id);
        $lokasi->update(['is_active' => !$lokasi->is_active]);

        return back()->with('success', 'Status tampil titik lokasi diperbarui.');
    }

    public function destroyLokasi($id)
    {
        $desa = $this->getDesa();
        $lokasi = PetaLokasi::where('desa_id', $desa->id)->findOrFail($id);
        if ($lokasi->foto && Storage::disk('public')->exists($lokasi->foto)) {
            Storage::disk('public')->delete($lokasi->foto);
        }
        $lokasi->delete();

        return back()->with('success', 'Titik lokasi berhasil dihapus.');
    }
}
