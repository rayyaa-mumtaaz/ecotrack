<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function penyetor(): User
    {
        return User::factory()->create(['role' => User::ROLE_USER, 'password' => 'lama12345']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_staff_cannot_open_penyetor_profile(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get('/profile')->assertForbidden();
    }

    public function test_penyetor_can_update_name_and_email(): void
    {
        $user = $this->penyetor();
        $this->actingAs($user)->put('/profile', ['name' => 'Nama Baru', 'email' => 'baru@example.com'])
            ->assertRedirect(route('profile.edit'));
        $this->assertSame('baru@example.com', $user->fresh()->email);
        $this->assertSame(User::ROLE_USER, $user->fresh()->role);
    }

    public function test_email_must_be_unique(): void
    {
        $other = User::factory()->create();
        $this->actingAs($this->penyetor())->put('/profile', ['name' => 'X', 'email' => $other->email])
            ->assertSessionHasErrors('email');
    }

    public function test_penyetor_can_change_password(): void
    {
        $user = $this->penyetor();
        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'lama12345',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
    }

    public function test_change_password_rejects_wrong_current_password(): void
    {
        $user = $this->penyetor();
        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'salah',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('lama12345', $user->fresh()->password));
    }
}
