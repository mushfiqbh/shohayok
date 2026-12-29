<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Enums\ReportSeverity;
use App\Models\DisasterReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DisasterReport> */
class DisasterReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(3),
            'severity' => fake()->randomElement(ReportSeverity::cases()),
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila' => fake()->word(),
            'latitude' => fake()->latitude(22.0, 25.5),
            'longitude' => fake()->longitude(89.0, 92.5),
            'image_path' => null,
            'status' => ApprovalStatus::Approved,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => ApprovalStatus::Pending]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => ['status' => ApprovalStatus::Rejected, 'rejection_reason' => 'Could not be verified.']);
    }
}
