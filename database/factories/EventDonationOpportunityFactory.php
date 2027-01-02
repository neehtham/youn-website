<?php

namespace Database\Factories;

use App\Models\EventDonationOpportunity;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EventDonationOpportunity> */
class EventDonationOpportunityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->words(3, true),
            'title_dv' => 'އެހީދޭނެ ފުރުސަތު',
            'slug' => fake()->unique()->slug(),
            'description' => fake()->sentence(),
            'description_dv' => 'ޒުވާނުންނަށް އެހީތެރިވުން.',
            'inquiry_deadline_at' => now()->addWeek(),
            'currency' => 'MVR',
            'target_amount' => '1000.00',
        ];
    }
}
