<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Stage 3: login, logout, dan pembatasan akses berdasarkan role.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function penyetor(): User
    {
        return User::factory()->create(['role' => User::ROLE_USER]);
    }

    public function test_admin_login_redirects_to_dashboard(): void
    {
        $admin = $this->admin();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_user_login_redirects_to_deposit_history(): void
    {
        $user = $this->penyetor();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/my-deposits');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_wrong_password_fails(): void
    {
        $user = $this->penyetor();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post('/login', [])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/my-deposits')->assertRedirect('/login');
    }

    public function test_user_cannot_open_admin_page(): void
    {
        $this->actingAs($this->penyetor())
            ->get('/admin/dashboard')
            ->assertForbidden()
            ->assertSee('Akses ditolak');
    }

    public function test_admin_cannot_open_user_page(): void
    {
        $this->actingAs($this->admin())
            ->get('/my-deposits')
            ->assertForbidden();
    }

    public function test_logged_in_user_opening_login_is_redirected_home(): void
    {
        $this->actingAs($this->admin())
            ->get('/login')
            ->assertRedirect('/admin/dashboard');
    }

    public function test_logout(): void
    {
        $this->actingAs($this->penyetor())
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    // Stage 7.3 — batas percobaan login (5 kali gagal per email + IP)

    public function test_login_is_locked_after_five_failed_attempts(): void
    {
        $user = $this->penyetor();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
        }

        // Percobaan ke-6 ditolak walaupun password benar
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_lockout_does_not_block_other_accounts_on_same_ip(): void
    {
        $a = $this->penyetor();
        $b = $this->penyetor();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $a->email, 'password' => 'salah']);
        }

        $this->post('/login', ['email' => $b->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($b);
    }

    public function test_successful_login_resets_failed_attempts(): void
    {
        $user = $this->penyetor();

        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        // Hitungan kembali dari awal: sisa 4 setelah 1 kali gagal
        $this->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau password salah. Sisa percobaan: 4.']);
    }
}
