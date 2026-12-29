<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function profilePayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test User',
            'email' => $user->email,
            'phone' => $user->phone,
            'blood_group' => $user->blood_group?->value,
            'division' => $user->division,
            'district' => $user->district,
            'upazila' => $user->upazila,
        ], $overrides);
    }

    public function test_profile_page_is_displayed()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get(route('profile.edit'));

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.update'), $this->profilePayload($user, [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]));

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_profile_can_update_phone_blood_group_and_location()
    {
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->patch(route('profile.update'), $this->profilePayload($user, [
                'phone' => '018 1234-5678',
                'blood_group' => 'AB-',
                'division' => 'Khulna',
                'district' => 'Jashore',
            ]))
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame('01812345678', $user->phone);
        $this->assertSame('AB-', $user->blood_group->value);
        $this->assertSame('Khulna', $user->division);
        $this->assertSame('Jashore', $user->district);
    }

    public function test_profile_rejects_invalid_phone_and_blood_group()
    {
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), $this->profilePayload($user, [
                'phone' => '999',
                'blood_group' => 'Z+',
            ]))
            ->assertSessionHasErrors(['phone', 'blood_group']);
    }

    public function test_profile_cannot_change_role_or_status()
    {
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->patch(route('profile.update'), $this->profilePayload($user, [
                'role' => 'admin',
                'status' => 'suspended',
            ]));

        $user->refresh();

        $this->assertSame('user', $user->role->value);
        $this->assertSame('active', $user->status->value);
    }

    public function test_email_is_stored_in_lowercase_so_the_user_can_still_log_in()
    {
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->patch(route('profile.update'), $this->profilePayload($user, [
                'email' => 'Test@Example.com',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('test@example.com', $user->refresh()->email);

        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'email' => 'Test@Example.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_email_must_be_unique_regardless_of_case()
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), $this->profilePayload($user, [
                'email' => 'Taken@Example.com',
            ]));

        $response
            ->assertSessionHasErrors('email')
            ->assertRedirect(route('profile.edit'));
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.update'), $this->profilePayload($user));

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete(route('profile.destroy'), [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home'));

        $this->assertGuest();
        // Accounts are soft deleted so old reports keep their author.
        $this->assertSoftDeleted($user);
    }

    public function test_correct_password_must_be_provided_to_delete_account()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->delete(route('profile.destroy'), [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->fresh());
    }
}
