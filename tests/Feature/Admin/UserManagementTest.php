<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_the_user_list()
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Findable Person']);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk();
    }

    public function test_admin_can_search_users_by_name_email_or_phone()
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Rahim Uddin', 'phone' => '01811111111']);
        User::factory()->create(['name' => 'Karim Ali', 'phone' => '01922222222']);

        $this->actingAs($admin)
            ->get('/admin/users?search=Rahim')
            ->assertInertia(fn ($page) => $page
                ->component('admin/users/Index')
                ->has('users.data', 1)
                ->where('users.data.0.name', 'Rahim Uddin'));

        $this->actingAs($admin)
            ->get('/admin/users?search=01922222222')
            ->assertInertia(fn ($page) => $page->has('users.data', 1));
    }

    public function test_admin_can_filter_users_by_status()
    {
        $admin = User::factory()->admin()->create();
        User::factory()->suspended()->create();

        $this->actingAs($admin)
            ->get('/admin/users?status=suspended')
            ->assertInertia(fn ($page) => $page->has('users.data', 1));
    }

    public function test_admin_can_change_another_users_role()
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->patch("/admin/users/{$user->id}/role", ['role' => 'volunteer'])
            ->assertSessionHasNoErrors();

        $this->assertSame(UserRole::Volunteer, $user->refresh()->role);
    }

    public function test_admin_cannot_demote_themselves()
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from('/admin/users')
            ->patch("/admin/users/{$admin->id}/role", ['role' => 'user'])
            ->assertSessionHasErrors('role');

        $this->assertSame(UserRole::Admin, $admin->refresh()->role);
    }

    public function test_admin_cannot_suspend_themselves()
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from('/admin/users')
            ->patch("/admin/users/{$admin->id}/status", ['status' => 'suspended'])
            ->assertSessionHasErrors('role');

        $this->assertSame(UserStatus::Active, $admin->refresh()->status);
    }

    public function test_admin_can_suspend_and_reactivate_a_user()
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->patch("/admin/users/{$user->id}/status", ['status' => 'suspended'])
            ->assertSessionHasNoErrors();

        $this->assertSame(UserStatus::Suspended, $user->refresh()->status);

        $this->actingAs($admin)
            ->patch("/admin/users/{$user->id}/status", ['status' => 'active'])
            ->assertSessionHasNoErrors();

        $this->assertSame(UserStatus::Active, $user->refresh()->status);
    }

    public function test_invalid_role_value_is_rejected()
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->from('/admin/users')
            ->patch("/admin/users/{$user->id}/role", ['role' => 'superuser'])
            ->assertSessionHasErrors('role');
    }

    public function test_general_user_cannot_change_roles()
    {
        $user = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($user)
            ->patch("/admin/users/{$target->id}/role", ['role' => 'admin'])
            ->assertForbidden();

        $this->assertSame(UserRole::User, $target->refresh()->role);
    }
}
