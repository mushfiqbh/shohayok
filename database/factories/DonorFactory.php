<?php

namespace Database\Factories;

use App\Enums\BloodGroup;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Donor> */
class DonorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->name(),
            'phone' => '01'.fake()->randomElement(['3', '5', '7', '8', '9']).fake()->numerify('########'),
            'blood_group' => fake()->randomElement(BloodGroup::cases()),
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila' => null,
            'latitude' => fake()->latitude(22.0, 25.5),
            'longitude' => fake()->longitude(89.0, 92.5),
            'last_donated_at' => fake()->optional()->dateTimeBetween('-2 years', '-100 days'),
            'is_available' => true,
        ];
    }
}
