<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_access_the_admin_panel(): void
    {
        $user = $this->createUserWithRole('administrator');

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Admin Dashboard')
            ->assertSee('User Dashboard');
    }

    public function test_staff_cannot_access_the_admin_panel(): void
    {
        $user = $this->createUserWithRole('staff');

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_administrator_sees_the_admin_panel_navigation_item_on_the_dashboard(): void
    {
        $user = $this->createUserWithRole('administrator');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertSee('Admin panel');
    }

    public function test_staff_does_not_see_the_admin_panel_navigation_item_on_the_dashboard(): void
    {
        $user = $this->createUserWithRole('staff');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertDontSee('Admin panel');
    }

    public function test_users_without_an_administrator_role_can_access_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_unverified_users_are_redirected_to_the_email_verification_prompt(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect('/dashboard/email-verification/prompt');
    }

    public function test_users_can_access_their_profile_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard/profile')
            ->assertOk()
            ->assertSee('Email address')
            ->assertSee('Password');
    }

    public function test_the_dashboard_user_menu_links_to_the_profile_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertSee(route('filament.dashboard.auth.profile'));
    }

    private function createUserWithRole(string $role): User
    {
        Role::create(['name' => $role, 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
