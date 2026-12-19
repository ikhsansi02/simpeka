<?php

namespace Tests\Feature;

use App\Models\PengaturanJamKerja;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengaturanJamKerjaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_selected_working_days(): void
    {
        $admin = Pengguna::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), [
                'nama_lokasi' => 'Kantor Utama',
                'latitude' => '-7.7700000',
                'longitude' => '110.3700000',
                'radius_meter' => 100,
                'nama_pengaturan' => 'Jam Kerja Reguler',
                'jam_masuk' => '08:00',
                'jam_pulang' => '17:00',
                'toleransi_menit' => 10,
                'zona_waktu' => 'Asia/Jakarta',
                'hari_kerja' => ['1', '2', '3', '4', '5', '6'],
            ])
            ->assertRedirect(route('admin.pengaturan.index'))
            ->assertSessionHas('success');

        $this->assertEquals(
            [1, 2, 3, 4, 5, 6],
            PengaturanJamKerja::query()->firstOrFail()->hari_kerja
        );
    }

    public function test_admin_must_select_at_least_one_working_day(): void
    {
        $admin = Pengguna::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.pengaturan.index'))
            ->put(route('admin.pengaturan.update'), [
                'nama_lokasi' => 'Kantor Utama',
                'latitude' => '-7.7700000',
                'longitude' => '110.3700000',
                'radius_meter' => 100,
                'nama_pengaturan' => 'Jam Kerja Reguler',
                'jam_masuk' => '08:00',
                'jam_pulang' => '17:00',
                'toleransi_menit' => 10,
                'zona_waktu' => 'Asia/Jakarta',
                'hari_kerja' => [],
            ])
            ->assertRedirect(route('admin.pengaturan.index'))
            ->assertSessionHasErrors('hari_kerja');
    }

    public function test_employee_cannot_change_working_days(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($employee)
            ->put(route('admin.pengaturan.update'), [
                'hari_kerja' => ['1', '2', '3', '4', '5'],
            ])
            ->assertForbidden();
    }
}
