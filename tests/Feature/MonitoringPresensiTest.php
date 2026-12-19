<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringPresensiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_attendance_monitoring_page(): void
    {
        $admin = Pengguna::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.monitoring-presensi'))
            ->assertOk()
            ->assertSee('Monitoring Presensi')
            ->assertSee('Daftar Presensi Hari Ini');
    }

    public function test_employee_cannot_open_admin_attendance_monitoring_page(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($employee)
            ->get(route('admin.monitoring-presensi'))
            ->assertForbidden();
    }
}
