<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\UsulanDesa;
use App\Models\PetaWilayah;
use App\Models\UsulanDukungan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UsulanPublicController extends Controller
{
    private function resolveDesa(string $slug): Desa
    {
        return Desa::where('slug', $slug)->orWhere('id', $slug)->firstOrFail();
    }

    public function index(Request $request, string $slug)
    {
        $desa = $this->resolveDesa($slug);

        $query = UsulanDesa::where('desa_id', $desa->id)
            ->where('is_approved', true);

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('judul', 'like', "%{$q}%")
                    ->orWhere('deskripsi', 'like', "%{$q}%")
                    ->orWhere('lokasi_dusun', 'like', "%{$q}%");
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $sort = $request->get('sort', 'terbanyak');
        if ($sort === 'terbaru') {
            $query->latest();
        } else {
            $query->orderByDesc('jumlah_dukungan')->latest();
        }

        $usulans = $query->paginate(12)->withQueryString();

        $stats = [
            'tayang' => UsulanDesa::where('desa_id', $desa->id)->where('is_approved', true)->count(),
            'dukungan' => (int) UsulanDesa::where('desa_id', $desa->id)->where('is_approved', true)->sum('jumlah_dukungan'),
            'direncanakan' => UsulanDesa::where('desa_id', $desa->id)->where('is_approved', true)->whereIn('status', ['rkpdes', 'dikerjakan'])->count(),
            'selesai' => UsulanDesa::where('desa_id', $desa->id)->where('is_approved', true)->where('status', 'selesai')->count(),
        ];

        $kategoris = [
            'Infrastruktur & Jalan',
            'Ekonomi & UMKM',
            'Pendidikan & Kesehatan',
            'Sosial, Pemuda & Budaya',
            'Lingkungan & Kebersihan',
            'Pelayanan Publik & Digital',
        ];

        $wilayahPeta = PetaWilayah::firstOrCreate(['desa_id' => $desa->id], ['center_lat' => -2.8500000, 'center_lng' => 108.1500000, 'zoom_level' => 14]);
        return view('public.usulan.index', compact('desa', 'usulans', 'stats', 'kategoris', 'sort', 'wilayahPeta'));
    }

    public function store(Request $request, string $slug)
    {
        $desa = $this->resolveDesa($slug);

        $validated = $request->validate([
            'nama_pengusul' => 'required|string|max:255',
            'nik' => 'required|digits:16',
            'no_hp' => 'required|string|max:25',
            'lokasi_dusun' => 'required|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'kategori' => 'required|string|max:100',
            'judul' => 'required|string|max:255',
            'deskripsi' => 'required|string|max:3000',
            'foto_pendukung' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'pdp_consent' => 'accepted',
        ], [
            'pdp_consent.accepted' => 'Anda wajib membaca dan menyetujui pernyataan Perlindungan Data Pribadi sebelum mengirim usulan.',
        ]);

        $path = null;
        if ($request->hasFile('foto_pendukung')) {
            $path = $request->file('foto_pendukung')->store('usulan-desa/' . $desa->id, 'public');
        }

        $kode = 'USL-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
        $now = now();

        DB::transaction(function () use ($desa, $validated, $path, $kode, $now) {
            $usulan = UsulanDesa::create([
                'desa_id' => $desa->id,
                'kode_usulan' => $kode,
                'nama_pengusul' => $validated['nama_pengusul'],
                'nik' => $validated['nik'],
                'no_hp' => $validated['no_hp'],
                'lokasi_dusun' => $validated['lokasi_dusun'],
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'kategori' => $validated['kategori'],
                'judul' => $validated['judul'],
                'deskripsi' => $validated['deskripsi'],
                'foto_pendukung' => $path,
                'is_approved' => false,
                'status' => 'dikirim',
                'jumlah_dukungan' => 1,
                'pdp_agreed_at' => $now,
            ]);

            UsulanDukungan::create([
                'usulan_desa_id' => $usulan->id,
                'nama_pendukung' => $validated['nama_pengusul'],
                'nik' => $validated['nik'],
                'pdp_agreed_at' => $now,
            ]);
        });

        return back()->with('success', 'Usulan Anda (' . $kode . ') berhasil dikirim dan sedang menunggu moderasi admin desa sebelum ditayangkan.');
    }

    public function dukung(Request $request, string $slug, $id)
    {
        $desa = $this->resolveDesa($slug);
        $usulan = UsulanDesa::where('desa_id', $desa->id)
            ->where('is_approved', true)
            ->findOrFail($id);

        $validated = $request->validate([
            'nama_pendukung' => 'required|string|max:255',
            'nik' => 'required|digits:16',
            'pdp_consent' => 'accepted',
        ], [
            'pdp_consent.accepted' => 'Anda wajib membaca dan menyetujui pernyataan Perlindungan Data Pribadi sebelum memberi dukungan.',
        ]);

        $sudahDukung = UsulanDukungan::where('usulan_desa_id', $usulan->id)
            ->where('nik', $validated['nik'])
            ->exists();

        if ($sudahDukung) {
            return back()->with('error', 'NIK tersebut sudah memberikan dukungan pada usulan ini.');
        }

        DB::transaction(function () use ($usulan, $validated) {
            UsulanDukungan::create([
                'usulan_desa_id' => $usulan->id,
                'nama_pendukung' => $validated['nama_pendukung'],
                'nik' => $validated['nik'],
                'pdp_agreed_at' => now(),
            ]);
            $usulan->increment('jumlah_dukungan');
        });

        return back()->with('success', 'Terima kasih! Dukungan Anda untuk usulan "' . $usulan->judul . '" berhasil ditambahkan.');
    }
}
