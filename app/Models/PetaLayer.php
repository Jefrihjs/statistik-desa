<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PetaLayer extends Model
{
    protected $fillable = [
        'desa_id',
        'nama_layer',
        'jenis_layer',
        'deskripsi',
        'geojson_data',
        'warna',
        'opacity',
        'is_active',
    ];

    protected $casts = [
        'geojson_data' => 'array',
        'opacity' => 'float',
        'is_active' => 'boolean',
    ];

    public function desa()
    {
        return $this->belongsTo(Desa::class);
    }

    public static function jenisList(): array
    {
        return [
            'desa' => 'Batas Desa',
            'dusun' => 'Batas Dusun',
            'rt' => 'Batas RT / RW',
            'jalan' => 'Jalan / Koridor',
            'lahan' => 'Pertanian / Wisata / Kawasan',
            'lainnya' => 'Layer Wilayah Lainnya',
        ];
    }
}
