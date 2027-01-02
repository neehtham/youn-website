<?php

namespace Database\Factories;

use App\Models\DonationInquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DonationInquiry>
 */
class DonationInquiryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'message' => fake()->paragraph(),
            'locale' => 'en',
        ];
    }
}
