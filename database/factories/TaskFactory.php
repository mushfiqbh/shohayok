<?php

namespace Database\Factories;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Task> */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila' => null,
            'status' => TaskStatus::Pending,
            'volunteer_id' => null,
            'created_by' => User::factory()->admin(),
            'due_date' => fake()->dateTimeBetween('now', '+14 days'),
        ];
    }
}
