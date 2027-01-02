<?php

namespace Database\Factories;

use App\Models\GalleryAlbum;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GalleryAlbum> */
class GalleryAlbumFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->words(3, true),
            'title_dv' => 'ފޮޓޯ ގެލެރީ',
            'slug' => fake()->unique()->slug(),
            'description' => fake()->paragraph(),
            'description_dv' => 'ފޮޓޯތަކުގެ އެކުތައް',
            'album_date' => now()->toDateString(),
        ];
    }
}
