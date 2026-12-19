<?php

namespace App\Console\Commands;

use App\Services\SkorsService;
use Illuminate\Console\Command;

class AkhiriSkorsKaryawan extends Command
{
    protected $signature = 'karyawan:akhiri-skors';

    protected $description = 'Aktifkan kembali akun karyawan yang masa skorsnya telah berakhir';

    public function handle(SkorsService $skorsService): int
    {
        $jumlah = $skorsService->aktifkanSkorsSelesai();

        $this->info("{$jumlah} karyawan selesai menjalani skors.");

        return self::SUCCESS;
    }
}
