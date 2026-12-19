<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PengaturanJamKerja extends Model
{
    use HasFactory;

    protected $table = 'pengaturan_jam_kerja';

    protected $fillable = [
        'nama_pengaturan',
        'jam_masuk',
        'jam_pulang',
        'toleransi_menit',
        'zona_waktu',
    ];

    protected function casts(): array
    {
        return [
            'jam_masuk' => 'datetime:H:i',
            'jam_pulang' => 'datetime:H:i',
            'toleransi_menit' => 'integer',
        ];
    }

    public function presensi()
    {
        return $this->hasMany(
            Presensi::class,
            'pengaturan_jam_kerja_id'
        );
    }
}
