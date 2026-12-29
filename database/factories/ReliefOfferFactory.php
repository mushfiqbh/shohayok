<?php

namespace Database\Factories;

use App\Enums\OfferStatus;
use App\Enums\ReliefCategory;
use App\Models\ReliefOffer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReliefOffer> */
class ReliefOfferFactory extends Factory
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
            'contact_phone' => '01'.fake()->randomElement(['3', '5', '7']).fake()->numerify('########'),
            'notes' => null,
            'status' => OfferStatus::Available,
        ];
    }
}
