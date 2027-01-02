<?php

namespace Database\Factories;

use App\Models\NewsGalleryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<NewsGalleryItem> */
class NewsGalleryItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'alt_text' => fake()->words(3, true),
            'alt_text_dv' => 'ފޮޓޯ',
            'sort_order' => 0,
        ];
    }
}
