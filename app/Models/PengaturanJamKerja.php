<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengaturanJamKerja extends Model
{
    use HasFactory;

    protected $table = 'pengaturan_jam_kerja';

    protected $fillable = [
        'nama_pengaturan',
        'jam_masuk',
        'jam_pulang',
        'batas_presensi_pulang_menit',
        'toleransi_menit',
        'zona_waktu',
        'hari_kerja',
    ];

    protected function casts(): array
    {
        return [
            'toleransi_menit' => 'integer',
            'batas_presensi_pulang_menit' => 'integer',
            'hari_kerja' => 'array',
        ];
    }

    public function getHariKerjaAttribute($value): array
    {
        return $value ? json_decode($value, true) : [1, 2, 3, 4, 5];
    }

    public function bekerjaPada(\DateTimeInterface $tanggal): bool
    {
        return in_array((int) $tanggal->format('N'), $this->hari_kerja, true);
    }

    public function presensi()
    {
        return $this->hasMany(
            Presensi::class,
            'pengaturan_jam_kerja_id'
        );
    }
}
