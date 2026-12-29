<?php

namespace Database\Factories;

use App\Enums\HospitalType;
use App\Models\Hospital;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Hospital> */
class HospitalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company().' Hospital',
            'type' => HospitalType::Hospital,
            'phone' => null,
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'address' => fake()->streetAddress(),
            'latitude' => fake()->latitude(22.0, 25.5),
            'longitude' => fake()->longitude(89.0, 92.5),
            'has_emergency' => true,
        ];
    }
}
