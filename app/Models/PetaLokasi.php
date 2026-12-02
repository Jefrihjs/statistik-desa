<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PetaLokasi extends Model
{
    protected $fillable = [
        'desa_id',
        'nama_lokasi',
        'kategori',
        'alamat_dusun',
        'latitude',
        'longitude',
        'deskripsi',
        'foto',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function desa()
    {
        return $this->belongsTo(Desa::class);
    }

    public static function kategoriList(): array
    {
        return [
            'pemerintahan' => ['label' => 'Pemerintahan & Layanan', 'icon' => '🏛️', 'color' => '#2563eb'],
            'pendidikan_kesehatan' => ['label' => 'Pendidikan & Kesehatan', 'icon' => '🏥', 'color' => '#059669'],
            'ibadah_umum' => ['label' => 'Rumah Ibadah & Fasum', 'icon' => '🕌', 'color' => '#7c3aed'],
            'wisata_umkm' => ['label' => 'Potensi Wisata & UMKM', 'icon' => '🌴', 'color' => '#d97706'],
            'rawan_bencana' => ['label' => 'Infrastruktur & Rawan Bencana', 'icon' => '⚠️', 'color' => '#dc2626'],
        ];
    }
}
