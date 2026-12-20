<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_cannot_access_any_admin_page_directly(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $adminPages = [
            route('admin.dashboard'),
            route('admin.monitoring-presensi'),
            route('admin.rekam-presensi'),
            route('admin.karyawan.index'),
            route('admin.karyawan.create'),
            route('admin.karyawan.show', $employee),
            route('admin.karyawan.edit', $employee),
            route('admin.cuti.index'),
            route('admin.laporan.index'),
            route('admin.laporan.export'),
            route('admin.laporan.cuti'),
            route('admin.laporan.cuti.export'),
            route('admin.pengaturan.index'),
        ];

        $this->actingAs($employee);

        foreach ($adminPages as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_admin_cannot_access_employee_pages_directly(): void
    {
        $admin = Pengguna::factory()->admin()->create([
            'status_akun' => 'Aktif',
        ]);

        $employeePages = [
            route('karyawan.dashboard'),
            route('karyawan.presensi'),
            route('karyawan.riwayat'),
            route('karyawan.cuti.index'),
        ];

        $this->actingAs($admin);

        foreach ($employeePages as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_employee_cannot_invoke_admin_mutation_endpoints(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($employee);

        $this->post(route('admin.karyawan.store'))->assertForbidden();

        $this->put(route('admin.pengaturan.update'))->assertForbidden();
    }

    public function test_admin_cannot_invoke_employee_mutation_endpoints(): void
    {
        $admin = Pengguna::factory()->admin()->create([
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($admin);

        $this->post(route('karyawan.cuti.store'))->assertForbidden();

        $this->post(route('karyawan.presensi.masuk'))->assertForbidden();

        $this->post(route('karyawan.presensi.pulang'))->assertForbidden();
    }

    public function test_guest_is_redirected_from_admin_pages_to_login(): void
    {
        $this->get(route('admin.laporan.index'))
            ->assertRedirect(route('login'));

        $this->get(route('admin.pengaturan.index'))
            ->assertRedirect(route('login'));
    }

    public function test_inactive_employee_cannot_continue_using_employee_routes(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Skors',
            'tanggal_mulai_skors' => '2026-12-20',
            'tanggal_akhir_skors' => '2026-12-27',
            'alasan_skors' => 'Pelanggaran disiplin',
        ]);

        $this->actingAs($employee)
            ->get(route('karyawan.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }


    public function test_inactive_admin_cannot_continue_using_admin_routes(): void
    {
        $admin = Pengguna::factory()->admin()->create([
            'status_akun' => 'Nonaktif',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }


    public function test_admin_cannot_change_employee_role_or_account_status_through_tampered_update_payload(): void
    {
        $admin = Pengguna::factory()->admin()->create([
            'status_akun' => 'Aktif',
        ]);

        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
            'status_kepegawaian' => 'Aktif',
            'email' => 'employee-update@example.test',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'jabatan' => $employee->jabatan,
                'no_telp' => $employee->no_telp,
                'email' => $employee->email,
                'status_kepegawaian' => 'Aktif',
                'role' => 'admin',
                'status_akun' => 'Nonaktif',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
            'status_kepegawaian' => 'Aktif',
        ]);
    }


    public function test_admin_cannot_view_or_modify_another_admin_through_employee_routes(): void
    {
        $admin = Pengguna::factory()->admin()->create([
            'status_akun' => 'Aktif',
            'email' => 'admin-target@example.test',
        ]);

        $actor = Pengguna::factory()->admin()->create([
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($actor);

        $this->get(route('admin.karyawan.show', $admin))->assertNotFound();
        $this->get(route('admin.karyawan.edit', $admin))->assertNotFound();

        $this->put(route('admin.karyawan.update', $admin), [
            'nama' => 'Nama Diubah',
            'email' => 'admin-target@example.test',
            'status_kepegawaian' => 'Aktif',
        ])->assertNotFound();

        $this->assertDatabaseHas('pengguna', [
            'id' => $admin->id,
            'nama' => $admin->nama,
            'role' => 'admin',
            'status_akun' => 'Aktif',
        ]);
    }

    public function test_admin_cannot_create_employee_with_tampered_role_or_account_status(): void
    {
        $admin = Pengguna::factory()->admin()->create([
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.karyawan.store'), [
                'nama' => 'Karyawan Baru',
                'jabatan' => 'Staff',
                'no_telp' => '081234567890',
                'email' => 'karyawan-baru@example.test',
                'password' => 'StrongPassword123!',
                'role' => 'admin',
                'status_akun' => 'Nonaktif',
                'status_kepegawaian' => 'Resign',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $this->assertDatabaseHas('pengguna', [
            'nama' => 'Karyawan Baru',
            'email' => 'karyawan-baru@example.test',
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
            'status_kepegawaian' => 'Aktif',
        ]);
    }

}
