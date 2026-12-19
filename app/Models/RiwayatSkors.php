<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatSkors extends Model
{
    protected $table = 'riwayat_skors';

    protected $fillable = [
        'pengguna_id',
        'tanggal_mulai',
        'tanggal_akhir',
        'alasan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_akhir' => 'date',
        ];
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}
