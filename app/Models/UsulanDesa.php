<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsulanDesa extends Model
{
    protected $fillable = [
        'desa_id',
        'kode_usulan',
        'nama_pengusul',
        'nik',
        'no_hp',
        'lokasi_dusun',
        'latitude',
        'longitude',
        'kategori',
        'judul',
        'deskripsi',
        'foto_pendukung',
        'is_approved',
        'status',
        'tanggapan_desa',
        'jumlah_dukungan',
        'pdp_agreed_at',
    ];

    protected $casts = [
        'is_approved' => 'boolean',
    ];

    public function getNamaPublikAttribute(): string
    {
        $parts = preg_split("/\s+/", trim($this->nama_pengusul));
        if (!$parts || count($parts) === 0) {
            return "Warga Terverifikasi";
        }
        $masked = array_map(function ($word) {
            $len = mb_strlen($word);
            if ($len <= 2) {
                return mb_substr($word, 0, 1) . "***";
            }
            return mb_substr($word, 0, 3) . "***";
        }, array_slice($parts, 0, 2));

        return implode(" ", $masked);
    }

    public function desa()
    {
        return $this->belongsTo(Desa::class);
    }

    public function dukungans()
    {
        return $this->hasMany(UsulanDukungan::class);
    }

    public static function statusMeta(string $status): array
    {
        return match ($status) {
            'dikirim' => ['step' => 1, 'label' => 'Usulan Dikirim', 'badge' => 'bg-slate-100 text-slate-700'],
            'diterima' => ['step' => 2, 'label' => 'Diterima', 'badge' => 'bg-sky-100 text-sky-700'],
            'musdes' => ['step' => 3, 'label' => 'Dibahas di Musdes', 'badge' => 'bg-indigo-100 text-indigo-700'],
            'rkpdes' => ['step' => 4, 'label' => 'Masuk Rencana (RKPDes)', 'badge' => 'bg-amber-100 text-amber-800'],
            'dikerjakan' => ['step' => 5, 'label' => 'Sedang Dikerjakan', 'badge' => 'bg-orange-100 text-orange-800'],
            'selesai' => ['step' => 6, 'label' => 'Selesai', 'badge' => 'bg-emerald-100 text-emerald-700'],
            'ditolak' => ['step' => 0, 'label' => 'Ditolak / Belum Dapat Diproses', 'badge' => 'bg-rose-100 text-rose-700'],
            default => ['step' => 1, 'label' => ucfirst($status), 'badge' => 'bg-slate-100 text-slate-700'],
        };
    }
}
