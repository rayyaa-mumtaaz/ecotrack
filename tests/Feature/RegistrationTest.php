<?php

namespace Tests\Feature;

use App\Models\DropPoint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Registrasi mandiri penyetor (role user) lewat halaman /register.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Penyetor Baru',
            'email' => 'penyetor.baru@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $overrides);
    }

    public function test_register_page_can_be_opened_by_guest(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Daftar sebagai Penyetor');
    }

    public function test_login_page_links_to_register_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(route('register'), false);
    }

    public function test_guest_can_register_as_penyetor_and_is_logged_in(): void
    {
        $this->post('/register', $this->validData())
            ->assertRedirect('/my-deposits')
            ->assertSessionHas('success');

        $user = User::where('email', 'penyetor.baru@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('Penyetor Baru', $user->name);
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registered_password_is_hashed_and_can_be_used_to_login(): void
    {
        $this->post('/register', $this->validData());

        $user = User::where('email', 'penyetor.baru@example.com')->firstOrFail();

        $this->assertNotSame('rahasia123', $user->password);
        $this->assertTrue(Hash::check('rahasia123', $user->password));

        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', ['email' => 'penyetor.baru@example.com', 'password' => 'rahasia123'])
            ->assertRedirect('/my-deposits');
    }

    public function test_registration_cannot_elevate_role_or_assign_drop_point(): void
    {
        $dropPoint = DropPoint::create([
            'name' => 'Drop Point Uji',
            'address' => 'Jl. Uji No. 1',
        ]);

        $this->post('/register', $this->validData([
            'role' => User::ROLE_SUPERADMIN,
            'drop_point_id' => $dropPoint->id,
        ]))->assertRedirect('/my-deposits');

        $user = User::where('email', 'penyetor.baru@example.com')->firstOrFail();

        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertNull($user->drop_point_id);
    }

    public function test_registered_penyetor_cannot_open_admin_page(): void
    {
        $this->post('/register', $this->validData());

        $this->get('/admin/dashboard')->assertForbidden();
    }

    public function test_registration_requires_all_fields(): void
    {
        $this->post('/register', [])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_registration_rejects_invalid_email(): void
    {
        $this->post('/register', $this->validData(['email' => 'bukan-email']))
            ->assertSessionHasErrors('email');

        $this->assertSame(0, User::count());
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'sudah.ada@example.com']);

        $this->post('/register', $this->validData(['email' => 'sudah.ada@example.com']))
            ->assertSessionHasErrors('email');

        $this->assertSame(1, User::count());
        $this->assertGuest();
    }

    public function test_registration_rejects_short_password(): void
    {
        $this->post('/register', $this->validData([
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]))->assertSessionHasErrors('password');

        $this->assertSame(0, User::count());
    }

    public function test_registration_rejects_mismatched_password_confirmation(): void
    {
        $this->post('/register', $this->validData(['password_confirmation' => 'beda12345']))
            ->assertSessionHasErrors('password');

        $this->assertSame(0, User::count());
    }

    public function test_logged_in_user_opening_register_is_redirected_home(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_USER]))
            ->get('/register')
            ->assertRedirect('/my-deposits');

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get('/register')
            ->assertRedirect('/admin/dashboard');
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/register', []);
        }

        $this->post('/register', $this->validData())->assertStatus(429);

        $this->assertSame(0, User::count());
    }
}
