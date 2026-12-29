<?php

namespace Tests\Feature\Auth;

use App\Enums\BloodGroup;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '01712345678',
            'blood_group' => 'O+',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila' => 'Dhanmondi',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $overrides);
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), $this->payload());

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'test@example.com')->firstOrFail();

        $this->assertSame('01712345678', $user->phone);
        $this->assertSame(BloodGroup::OPositive, $user->blood_group);
        $this->assertSame('Dhaka', $user->division);
        $this->assertSame('Dhaka', $user->district);
    }

    public function test_phone_is_normalised_before_saving()
    {
        $this->post(route('register.store'), $this->payload(['phone' => '+880 1712-345678']));

        $this->assertSame('01712345678', User::where('email', 'test@example.com')->firstOrFail()->phone);
    }

    public function test_registration_cannot_set_role_or_status()
    {
        $this->post(route('register.store'), $this->payload([
            'role' => 'admin',
            'status' => 'suspended',
        ]));

        $user = User::where('email', 'test@example.com')->firstOrFail();

        $this->assertSame(UserRole::User, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
    }

    public function test_invalid_bangladesh_phone_is_rejected()
    {
        $response = $this->from(route('register'))->post(route('register.store'), $this->payload([
            'phone' => '12345',
        ]));

        $response->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_duplicate_phone_is_rejected()
    {
        User::factory()->create(['phone' => '01712345678']);

        $response = $this->from(route('register'))->post(route('register.store'), $this->payload());

        $response->assertSessionHasErrors('phone');
    }

    public function test_invalid_blood_group_is_rejected()
    {
        $response = $this->from(route('register'))->post(route('register.store'), $this->payload([
            'blood_group' => 'C+',
        ]));

        $response->assertSessionHasErrors('blood_group');
        $this->assertGuest();
    }

    public function test_district_must_belong_to_the_chosen_division()
    {
        $response = $this->from(route('register'))->post(route('register.store'), $this->payload([
            'division' => 'Sylhet',
            'district' => 'Dhaka',
        ]));

        $response->assertSessionHasErrors('district');
        $this->assertGuest();
    }
}
