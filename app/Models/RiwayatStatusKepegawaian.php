<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatStatusKepegawaian extends Model
{
    protected $table = 'riwayat_status_kepegawaian';

    protected $fillable = [
        'pengguna_id',
        'status_sebelumnya',
        'status_baru',
        'keterangan',
        'diubah_oleh',
    ];

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function admin()
    {
        return $this->belongsTo(Pengguna::class, 'diubah_oleh');
    }
}
