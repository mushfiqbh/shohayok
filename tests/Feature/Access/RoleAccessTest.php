<?php

namespace Tests\Feature\Access;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_general_user_gets_403_on_admin_and_volunteer_pages()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->get('/volunteer/dashboard')->assertForbidden();
    }

    public function test_volunteer_gets_403_on_admin_pages()
    {
        $volunteer = User::factory()->volunteer()->create();

        $this->actingAs($volunteer)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($volunteer)->get('/volunteer/dashboard')->assertOk();
    }

    public function test_admin_gets_403_on_volunteer_pages()
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/volunteer/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
    }

    public function test_guests_are_redirected_to_login_from_role_pages()
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/volunteer/dashboard')->assertRedirect(route('login'));
    }

    public function test_each_role_lands_on_its_own_dashboard()
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))->assertOk();

        $this->actingAs(User::factory()->volunteer()->create())
            ->get(route('dashboard'))->assertRedirect(route('volunteer.dashboard'));

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_suspending_a_logged_in_user_ends_their_session_on_next_request()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $user->forceFill(['status' => 'suspended'])->save();

        $this->actingAs($user->refresh())
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
