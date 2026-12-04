<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_users_can_view_dashboard_with_role_context(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::where('email', 'manager@assetlending.demo')->firstOrFail();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard', false)
            ->where('auth.user.email', 'manager@assetlending.demo')
            ->where('auth.user.roles.0', 'manager')
            ->has('summary', fn (Assert $summary) => $summary
                ->where('totalAssets', 0)
                ->where('borrowedAssets', 0)
                ->where('availableAssets', 0)
                ->where('overdueAssets', 0)
            )
        );
    }
}
