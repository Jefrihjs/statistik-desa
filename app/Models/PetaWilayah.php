<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PetaWilayah extends Model
{
    protected $fillable = [
        'desa_id',
        'center_lat',
        'center_lng',
        'zoom_level',
        'geojson_path',
        'warna_batas',
    ];

    public function desa()
    {
        return $this->belongsTo(Desa::class);
    }
}
