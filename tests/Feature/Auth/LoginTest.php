<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::where('email', 'admin@example.com')->firstOrFail();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/dashboard');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::where('email', 'staff@example.com')->firstOrFail();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    public function test_seeded_rbac_roles_are_assigned_correctly(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->assertTrue(User::where('email', 'owner@example.com')->firstOrFail()->hasRole('owner'));
        $this->assertTrue(User::where('email', 'admin@example.com')->firstOrFail()->hasRole('admin'));
        $this->assertTrue(User::where('email', 'manager@example.com')->firstOrFail()->hasRole('manager'));
        $this->assertTrue(User::where('email', 'staff@example.com')->firstOrFail()->hasRole('staff'));
    }
}
