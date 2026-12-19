<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_root_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_active_admin_can_log_in_and_is_redirected_to_admin_dashboard(): void
    {
        $admin = Pengguna::factory()->admin()->create([
            'email' => 'admin@example.test',
            'password' => 'StrongPassword123!',
            'status_akun' => 'Aktif',
        ]);

        $this->post(route('login.process'), [
            'email' => $admin->email,
            'password' => 'StrongPassword123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_inactive_account_cannot_log_in(): void
    {
        Pengguna::factory()->create([
            'email' => 'inactive@example.test',
            'password' => 'StrongPassword123!',
            'status_akun' => 'Nonaktif',
        ]);

        $this->post(route('login.process'), [
            'email' => 'inactive@example.test',
            'password' => 'StrongPassword123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_employee_cannot_access_admin_dashboard(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($employee)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_cannot_access_employee_dashboard(): void
    {
        $admin = Pengguna::factory()->admin()->create([
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('karyawan.dashboard'))
            ->assertForbidden();
    }
}
