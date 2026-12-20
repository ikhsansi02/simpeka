<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Presensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RekamPresensiTest extends TestCase
{
    use RefreshDatabase;

    private function buatPresensi(Pengguna $karyawan, string $tanggal, string $status, int $terlambat = 0): void
    {
        $pengaturanId = DB::table('pengaturan_jam_kerja')->insertGetId([
            'nama_pengaturan' => 'Reguler',
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '17:00:00',
            'toleransi_menit' => 10,
            'zona_waktu' => 'Asia/Jakarta',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Presensi::create([
            'pengguna_id' => $karyawan->id,
            'pengaturan_jam_kerja_id' => $pengaturanId,
            'tanggal' => $tanggal,
            'waktu_masuk' => $status === 'Tidak Hadir' ? null : $tanggal.' 08:00:00',
            'waktu_pulang' => $status === 'Tidak Hadir' ? null : $tanggal.' 17:00:00',
            'status_kehadiran' => $status,
            'menit_terlambat' => $terlambat,
        ]);
    }

    public function test_admin_can_view_employee_attendance_records_and_summary(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'nama' => 'Karyawan Terpilih']);
        $this->buatPresensi($employee, '2026-12-03', 'Hadir');
        $this->buatPresensi($employee, '2026-12-04', 'Terlambat', 15);
        $this->buatPresensi($employee, '2026-12-05', 'Tidak Hadir');

        $this->actingAs($admin)
            ->get(route('admin.rekam-presensi', [
                'pengguna_id' => $employee->id,
                'tanggal_mulai' => '2026-12-01',
                'tanggal_selesai' => '2026-12-10',
            ]))
            ->assertOk()
            ->assertSee('Rekam Presensi Karyawan')
            ->assertSee('Karyawan Terpilih')
            ->assertSee('Total catatan')
            ->assertSee('Tidak Hadir')
            ->assertSee('15 menit');
    }

    public function test_attendance_records_can_be_filtered_by_employee(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $selected = Pengguna::factory()->create(['role' => 'karyawan', 'nama' => 'Karyawan A']);
        $other = Pengguna::factory()->create(['role' => 'karyawan', 'nama' => 'Karyawan B']);
        $this->buatPresensi($selected, '2026-12-03', 'Hadir');
        $this->buatPresensi($other, '2026-12-03', 'Hadir');

        $response = $this->actingAs($admin)->get(route('admin.rekam-presensi', [
            'pengguna_id' => $selected->id,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-10',
        ]));

        $response->assertOk();
        preg_match('/<tbody>(.*?)<\\/tbody>/s', $response->getContent(), $body);
        $this->assertStringContainsString('Karyawan A', $body[1] ?? '');
        $this->assertStringNotContainsString('Karyawan B', $body[1] ?? '');
    }

    public function test_employee_cannot_access_admin_attendance_records(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->actingAs($employee)
            ->get(route('admin.rekam-presensi'))
            ->assertForbidden();
    }
}
