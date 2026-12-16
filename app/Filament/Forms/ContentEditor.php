<?php

namespace App\Filament\Forms;

use App\Models\ContentDocument;
use Athphane\FilamentEditorjs\Forms\Components\EditorjsTextField;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Renderless;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\HasMedia;

class ContentEditor extends EditorjsTextField
{
    // Filament 5 validates the upload against the field's state path.
    protected string $view = 'content.editor';

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Page content')
            ->default(['blocks' => []])
            ->formatStateUsing(fn (?array $state, ?HasMedia $record): array => ContentDocument::forEditing($state, $record))
            ->mutateDehydratedStateUsing(fn (?array $state): array => ContentDocument::normalize($state))
            ->helperText('Use headings, text, lists, quotes and images. Save a new record before uploading images inside the text.')
            ->columnSpanFull();
    }

    public static function coverField(): SpatieMediaLibraryFileUpload
    {
        return static::mediaField('cover', 'Cover image')->maxFiles(1);
    }

    public static function galleryField(): SpatieMediaLibraryFileUpload
    {
        return static::mediaField('gallery', 'Gallery')->multiple()->reorderable()->columnSpanFull();
    }

    #[Exposed]
    #[Renderless]
    public function processUploadedFileAndGetUrl(string $tempFileIdentifier): ?string
    {
        $upload = data_get($this->getLivewire(), "componentFileAttachments.{$this->getStatePath()}");
        if (! $this->recordExists() || ! $upload instanceof TemporaryUploadedFile || $upload->getFilename() !== $tempFileIdentifier) {
            return null;
        }

        return parent::processUploadedFileAndGetUrl($tempFileIdentifier);
    }

    public function saveUploadedFileAttachment(TemporaryUploadedFile $file): mixed
    {
        Validator::validate(['image' => $file], ['image' => 'required|file|mimes:jpg,jpeg,png,webp|max:5120']);

        return parent::saveUploadedFileAttachment($file);
    }

    public function getFileAttachmentUrl(mixed $file): ?string
    {
        $record = $this->getRecord();
        if (! $record instanceof HasMedia || ! is_string($file)) {
            return null;
        }

        $media = $record->media()->where('collection_name', $record->editorjsMediaCollectionName())
            ->where('uuid', $file)->first();

        return $media ? json_encode([
            'id' => $media->id,
            'url' => route('content.media', $media->uuid, absolute: false),
        ]) : null;
    }

    private static function mediaField(string $collection, string $label): SpatieMediaLibraryFileUpload
    {
        return RevisionMediaUpload::make($collection)->label($label)
            ->filterMediaUsing(fn (Collection $media) => $media->reject(fn ($item) => $item->getCustomProperty('draft_removed')))
            ->collection($collection)->disk('local')->visibility('private')
            ->image()->acceptedFileTypes(config('filament-editorjs.image_mime_types'))->maxSize(5120);
    }
}
