<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_root_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_login_regenerates_the_session_id(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'email' => 'session@example.test',
            'password' => 'StrongPassword123!',
            'status_akun' => 'Aktif',
        ]);

        $this->get(route('login'));

        $sessionIdBeforeLogin = session()->getId();

        $this->post(route('login.process'), [
            'email' => $employee->email,
            'password' => 'StrongPassword123!',
        ])->assertRedirect(route('karyawan.dashboard'));

        $this->assertAuthenticatedAs($employee);
        $this->assertNotSame($sessionIdBeforeLogin, session()->getId());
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

    public function test_deactivated_employee_is_logged_out_and_cannot_continue_existing_session(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($employee);

        $employee->update(['status_akun' => 'Nonaktif']);

        $this->get(route('karyawan.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivated_admin_is_logged_out_and_cannot_continue_existing_session(): void
    {
        $admin = Pengguna::factory()->admin()->create([
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($admin);

        $admin->update(['status_akun' => 'Nonaktif']);

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_active_employee_can_log_in_and_is_redirected_to_employee_dashboard(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'email' => 'employee@example.test',
            'password' => 'StrongPassword123!',
            'status_akun' => 'Aktif',
        ]);

        $this->post(route('login.process'), [
            'email' => $employee->email,
            'password' => 'StrongPassword123!',
        ])->assertRedirect(route('karyawan.dashboard'));

        $this->assertAuthenticatedAs($employee);
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'email' => 'limited@example.test',
            'password' => 'StrongPassword123!',
            'status_akun' => 'Aktif',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.process'), [
                'email' => $employee->email,
                'password' => 'WrongPassword123!',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.process'), [
            'email' => $employee->email,
            'password' => 'StrongPassword123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->travel(61)->seconds();

        $this->post(route('login.process'), [
            'email' => $employee->email,
            'password' => 'StrongPassword123!',
        ])->assertRedirect(route('karyawan.dashboard'));

        $this->assertAuthenticatedAs($employee);
    }


    public function test_authenticated_user_is_logged_out_and_cannot_reuse_protected_session(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($employee)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->get(route('karyawan.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_logout_invalidates_the_session_and_regenerates_the_csrf_token(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($employee);

        $sessionIdBeforeLogout = session()->getId();
        $csrfTokenBeforeLogout = session()->token();

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNotSame($sessionIdBeforeLogout, session()->getId());
        $this->assertNotSame($csrfTokenBeforeLogout, session()->token());
    }

    public function test_guest_cannot_call_logout_endpoint(): void
    {
        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }


    public function test_user_password_is_hashed_and_hidden_from_serialized_data(): void
    {
        $plainPassword = 'StrongPassword123!';

        $user = Pengguna::factory()->create([
            'password' => $plainPassword,
        ]);

        $this->assertNotSame($plainPassword, $user->password);
        $this->assertTrue(Hash::check($plainPassword, $user->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
    }

}
