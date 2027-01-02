<?php

namespace Database\Seeders;

use App\Models\GalleryAlbum;
use App\Models\MediaAsset;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GalleryAlbumSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $images = MediaAsset::whereHas('media', fn ($query) => $query->where('collection_name', 'asset'))->limit(3)->pluck('id')->all();
        if ($images === []) {
            return;
        }

        DB::transaction(function () use ($images): void {
            $album = GalleryAlbum::firstOrCreate(['slug' => 'gallery-showcase'], [
                'title' => 'Gallery showcase',
                'title_dv' => 'ފޮޓޯ ގެލެރީ',
                'description' => 'Sample album for reviewing the gallery editor.',
                'description_dv' => 'ނަމޫނާއަށް ހެދި ގެލެރީ.',
                'album_date' => today(),
                'cover_media_asset_id' => $images[0],
            ]);
            if ($album->wasRecentlyCreated) {
                $album->replaceImages($images);
            }
        });
    }
}
