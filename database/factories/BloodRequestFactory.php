<?php

namespace Database\Factories;

use App\Enums\BloodGroup;
use App\Enums\RequestStatus;
use App\Enums\Urgency;
use App\Models\BloodRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BloodRequest> */
class BloodRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'patient_name' => fake()->name(),
            'blood_group' => fake()->randomElement(BloodGroup::cases()),
            'units' => fake()->numberBetween(1, 3),
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila' => null,
            'hospital' => 'Dhaka Medical College Hospital',
            'contact_phone' => '01'.fake()->randomElement(['3', '5', '7']).fake()->numerify('########'),
            'needed_by' => fake()->dateTimeBetween('now', '+10 days'),
            'urgency' => fake()->randomElement(Urgency::cases()),
            'status' => RequestStatus::Open,
            'notes' => null,
        ];
    }
}
