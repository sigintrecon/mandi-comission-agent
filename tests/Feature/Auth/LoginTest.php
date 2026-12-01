<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_login_page_is_available_at_login_path(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertViewIs('auth.login');

        $this->get('/')
            ->assertRedirect('/login');
    }

    public function test_inactive_user_cannot_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'role' => 'viewer',
            'is_active' => false,
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_active_user_can_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'role' => 'viewer',
            'is_active' => true,
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }
}
