<?php

namespace Database\Factories;

use App\Models\FundraisingProgressLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FundraisingProgressLog> */
class FundraisingProgressLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'previous_amount' => '0.00',
            'new_amount' => '50.00',
            'currency' => 'MVR',
            'changed_by' => User::factory()->state(['role' => 'admin']),
        ];
    }
}
