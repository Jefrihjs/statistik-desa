<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsulanDukungan extends Model
{
    protected $fillable = [
        'usulan_desa_id',
        'nama_pendukung',
        'nik',
        'pdp_agreed_at',
    ];

    public function usulan()
    {
        return $this->belongsTo(UsulanDesa::class, 'usulan_desa_id');
    }
}
