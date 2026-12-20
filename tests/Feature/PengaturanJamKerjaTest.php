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
            'batas_presensi_pulang_menit' => 60,
                'batas_presensi_pulang_menit' => 60,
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
            'batas_presensi_pulang_menit' => 60,
                'batas_presensi_pulang_menit' => 60,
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

    public function test_admin_cannot_save_invalid_location_or_working_hours(): void
    {
        $admin = Pengguna::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.pengaturan.index'))
            ->put(route('admin.pengaturan.update'), [
                'nama_lokasi' => 'Kantor Utama',
                'latitude' => '120',
                'longitude' => '110.3700000',
                'radius_meter' => 100,
                'nama_pengaturan' => 'Jam Kerja Reguler',
                'jam_masuk' => '17:00',
                'jam_pulang' => '08:00',
                'toleransi_menit' => 10,
            'batas_presensi_pulang_menit' => 60,
                'batas_presensi_pulang_menit' => 60,
                'zona_waktu' => 'Asia/Jakarta',
                'hari_kerja' => ['1', '2', '3', '4', '5'],
            ])
            ->assertRedirect(route('admin.pengaturan.index'))
            ->assertSessionHasErrors(['latitude', 'jam_pulang']);

        $this->assertDatabaseCount('pengaturan_jam_kerja', 0);
        $this->assertDatabaseMissing('pengaturan_lokasi', [
            'latitude' => 120,
        ]);
    }

    public function test_repeated_settings_updates_keep_a_single_canonical_record(): void
    {
        $admin = Pengguna::factory()->admin()->create();

        $data = [
            'nama_lokasi' => 'Kantor Utama',
            'latitude' => '-7.7700000',
            'longitude' => '110.3700000',
            'radius_meter' => 100,
            'nama_pengaturan' => 'Jam Kerja Reguler',
            'jam_masuk' => '08:00',
            'jam_pulang' => '17:00',
            'toleransi_menit' => 10,
            'batas_presensi_pulang_menit' => 60,
            'zona_waktu' => 'Asia/Jakarta',
            'hari_kerja' => ['1', '2', '3', '4', '5'],
        ];

        $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), $data)
            ->assertRedirect(route('admin.pengaturan.index'));

        $data['nama_lokasi'] = 'Kantor Cabang';
        $data['jam_masuk'] = '09:00';

        $this->put(route('admin.pengaturan.update'), $data)
            ->assertRedirect(route('admin.pengaturan.index'));

        $this->assertDatabaseCount('pengaturan_lokasi', 1);
        $this->assertDatabaseCount('pengaturan_jam_kerja', 1);
        $this->assertDatabaseHas('pengaturan_lokasi', [
            'id' => 1,
            'nama_lokasi' => 'Kantor Cabang',
        ]);
        $this->assertDatabaseHas('pengaturan_jam_kerja', [
            'id' => 1,
            'jam_masuk' => '09:00',
        ]);
    }

    public function test_admin_cannot_save_duplicate_working_days(): void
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
            'batas_presensi_pulang_menit' => 60,
                'batas_presensi_pulang_menit' => 60,
                'zona_waktu' => 'Asia/Jakarta',
                'hari_kerja' => ['1', '2', '2', '3'],
            ])
            ->assertRedirect(route('admin.pengaturan.index'))
            ->assertSessionHasErrors('hari_kerja.2');

        $this->assertDatabaseCount('pengaturan_jam_kerja', 0);
        $this->assertDatabaseCount('pengaturan_lokasi', 1);
    }

    public function test_guest_cannot_open_or_update_settings(): void
    {
        $this->get(route('admin.pengaturan.index'))
            ->assertRedirect(route('login'));

        $this->put(route('admin.pengaturan.update'), [])
            ->assertRedirect(route('login'));
    }
}
