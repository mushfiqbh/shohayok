<?php

namespace Database\Factories;

use App\Enums\ReliefCategory;
use App\Enums\RequestStatus;
use App\Enums\Urgency;
use App\Models\ReliefNeed;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReliefNeed> */
class ReliefNeedFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category' => fake()->randomElement(ReliefCategory::cases()),
            'title' => fake()->words(3, true),
            'quantity' => fake()->numberBetween(10, 500).' units',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila' => null,
            'urgency' => fake()->randomElement(Urgency::cases()),
            'contact_phone' => '01'.fake()->randomElement(['3', '5', '7']).fake()->numerify('########'),
            'notes' => null,
            'status' => RequestStatus::Open,
        ];
    }
}
