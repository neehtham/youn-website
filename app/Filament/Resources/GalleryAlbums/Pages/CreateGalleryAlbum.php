<?php

namespace App\Filament\Resources\GalleryAlbums\Pages;

use App\Filament\Resources\GalleryAlbums\GalleryAlbumResource;
use App\Models\GalleryAlbum;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;

class CreateGalleryAlbum extends CreateRecord
{
    protected static string $resource = GalleryAlbumResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function handleRecordCreation(array $data): GalleryAlbum
    {
        $album = GalleryAlbum::create(Arr::except($data, ['image_ids']));
        $album->replaceImages($data['image_ids'] ?? []);

        return $album;
    }
}
