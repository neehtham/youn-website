<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class RevisionMediaUpload extends SpatieMediaLibraryFileUpload
{
    public function deleteAbandonedFiles(): void
    {
        if (! $this->isDeletable()) {
            return;
        }

        $selected = array_map(strtolower(...), array_keys($this->getRawState() ?? []));
        $removed = $this->getScopedMedia()->reject(fn (Media $media): bool => in_array(strtolower($media->uuid), $selected, true));
        foreach ($removed as $media) {
            $media->setCustomProperty('draft_removed', true)->save();
        }

        if ($removed->isNotEmpty()) {
            $this->getRecord()->markPendingRevision();
        }
    }
}
