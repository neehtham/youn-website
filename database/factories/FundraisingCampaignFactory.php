<?php

namespace Database\Factories;

use App\Models\FundraisingCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FundraisingCampaign> */
class FundraisingCampaignFactory extends Factory
{
    public function definition(): array
    {
        $document = fn (string $text): array => ['blocks' => [['type' => 'paragraph', 'data' => ['text' => $text]]]];

        return [
            'title' => fake()->words(3, true),
            'title_dv' => 'ފަންޑު ހޯދާ ކެމްޕޭން',
            'slug' => fake()->unique()->slug(),
            'description' => $document(fake()->sentence()),
            'description_dv' => $document('ޒުވާނުންނަށް އެހީތެރިވުން.'),
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addWeek(),
            'currency' => 'MVR',
            'target_amount' => '1000.00',
        ];
    }
}
