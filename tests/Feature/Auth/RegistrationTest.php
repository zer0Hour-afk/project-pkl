<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_admin_can_create_accounts_with_restricted_roles(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'role' => 'operator',
            'password' => 'SiremonPass!2026',
            'password_confirmation' => 'SiremonPass!2026',
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'role' => 'operator']);
    }
}
