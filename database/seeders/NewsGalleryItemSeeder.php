<?php

namespace Database\Seeders;

use App\Models\MediaAsset;
use App\Models\News;
use App\Models\NewsGalleryItem;
use Illuminate\Database\Seeder;

class NewsGalleryItemSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $news = News::where('slug', 'inside-the-roundtable')->whereNull('published_snapshot')->first();
        $asset = MediaAsset::whereHas('media', fn ($query) => $query->where('collection_name', 'asset'))->first();

        if ($news && $asset && ! $news->galleryItems()->exists()) {
            NewsGalleryItem::factory()->for($news)->for($asset, 'asset')->create();
        }
    }
}
