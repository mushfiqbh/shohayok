<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Enums\Availability;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VolunteerProfile> */
class VolunteerProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'skills' => fake()->randomElements(['first_aid', 'driving', 'cooking', 'rescue', 'logistics'], 2),
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila' => null,
            'availability' => fake()->randomElement(Availability::cases()),
            'motivation' => fake()->sentence(),
            'status' => ApprovalStatus::Approved,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => ApprovalStatus::Pending]);
    }
}
