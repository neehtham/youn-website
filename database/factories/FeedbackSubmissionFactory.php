<?php

namespace Database\Factories;

use App\Models\FeedbackSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeedbackSubmission>
 */
class FeedbackSubmissionFactory extends Factory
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
            'section_key' => 'home',
            'source_url' => '/en',
        ];
    }
}
