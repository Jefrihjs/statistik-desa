<?php

namespace App\Http\Controllers\Desa;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\UsulanDesa;
use Illuminate\Http\Request;

class UsulanDesaController extends Controller
{
    private function getDesa(): Desa
    {
        abort_unless((bool) auth()->user()->is_usulan_active, 403, 'Modul Usulan Desa belum diaktifkan oleh admin kabupaten.');
        return auth()->user()->desa ?? Desa::findOrFail(auth()->user()->desa_id);
    }

    public function index(Request $request)
    {
        $desa = $this->getDesa();

        $query = UsulanDesa::where('desa_id', $desa->id)
            ->orderByDesc('jumlah_dukungan')
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('moderasi')) {
            if ($request->moderasi === 'pending') {
                $query->where('is_approved', false);
            } elseif ($request->moderasi === 'tayang') {
                $query->where('is_approved', true);
            }
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('judul', 'like', "%{$q}%")
                    ->orWhere('nama_pengusul', 'like', "%{$q}%")
                    ->orWhere('kode_usulan', 'like', "%{$q}%");
            });
        }

        $usulans = $query->paginate(15)->withQueryString();

        $stats = [
            'menunggu_moderasi' => UsulanDesa::where('desa_id', $desa->id)->where('is_approved', false)->count(),
            'tayang' => UsulanDesa::where('desa_id', $desa->id)->where('is_approved', true)->count(),
            'total_dukungan' => (int) UsulanDesa::where('desa_id', $desa->id)->where('is_approved', true)->sum('jumlah_dukungan'),
            'rkpdes_dikerjakan' => UsulanDesa::where('desa_id', $desa->id)->whereIn('status', ['rkpdes', 'dikerjakan'])->count(),
            'selesai' => UsulanDesa::where('desa_id', $desa->id)->where('status', 'selesai')->count(),
        ];

        return view('desa.usulan.index', compact('desa', 'usulans', 'stats'));
    }

    public function updateStatus(Request $request, $id)
    {
        $desa = $this->getDesa();
        $usulan = UsulanDesa::where('desa_id', $desa->id)->findOrFail($id);

        $validated = $request->validate([
            'is_approved' => 'required|boolean',
            'status' => 'required|in:dikirim,diterima,musdes,rkpdes,dikerjakan,selesai,ditolak',
            'tanggapan_desa' => 'nullable|string|max:1000',
        ]);

        // Jika status dipilih Diterima/Musdes/RKPDes/Dikerjakan/Selesai, otomatis tayang di publik
        if (in_array($validated['status'], ['diterima', 'musdes', 'rkpdes', 'dikerjakan', 'selesai'])) {
            $validated['is_approved'] = true;
        }

        // Jika admin memilih "Tayangkan di Halaman Publik" tapi status masih "dikirim", naikkan ke "diterima"
        if ($validated['is_approved'] && $validated['status'] === 'dikirim') {
            $validated['status'] = 'diterima';
        }

        // Jika ditolak, otomatis sembunyikan dari publik
        if ($validated['status'] === 'ditolak') {
            $validated['is_approved'] = false;
        }

        $usulan->update($validated);

        return back()->with('success', 'Usulan ' . $usulan->kode_usulan . ' berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $desa = $this->getDesa();
        $usulan = UsulanDesa::where('desa_id', $desa->id)->findOrFail($id);
        $usulan->delete();

        return back()->with('success', 'Usulan warga berhasil dihapus.');
    }
}
