<?php

namespace App\Filament\Forms;

use App\Filament\Resources\MediaAssets\MediaAssetResource;
use App\Models\ContentDocument;
use App\Models\MediaAsset;
use Athphane\FilamentEditorjs\Forms\Components\EditorjsTextField;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Renderless;
use Livewire\Component;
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
            ->hintAction(Action::make('insertLibraryImage')->label('Insert library image')
                ->schema([self::newAssetSelect('asset')->label('Image')->required()])
                ->action(function (array $data, Component $livewire): void {
                    abort_unless(auth()->user()?->canEditContent(), 403);
                    $asset = MediaAsset::findOrFail($data['asset']);
                    $livewire->dispatch('insert-library-image', field: $this->getStatePath(), uuid: $asset->uuid,
                        url: MediaAsset::deliveryUrl($asset->uuid));
                }))
            ->columnSpanFull();
    }

    public static function newAssetSelect(string $name): Select
    {
        return Select::make($name)->searchable()->rules(['exists:media_assets,id'])
            ->options(fn (): array => MediaAsset::latest('id')->limit(20)->pluck('alt_text', 'id')->all())
            ->getSearchResultsUsing(fn (string $search): array => MediaAsset::whereLike('alt_text', '%'.$search.'%')
                ->orderBy('alt_text')->limit(50)->pluck('alt_text', 'id')->all())
            ->getOptionLabelUsing(fn ($value): ?string => MediaAsset::find($value)?->alt_text);
    }

    public static function coverAssetField(): Select
    {
        return Select::make('cover_media_asset_id')->label('Cover from media library')->relationship('cover', 'alt_text')
            ->searchable()
            ->hintAction(Action::make('mediaLibrary')->label('Manage images')->url(MediaAssetResource::getUrl())->openUrlInNewTab());
    }

    public static function coverField(): SpatieMediaLibraryFileUpload
    {
        return static::mediaField('cover', 'Existing cover upload')->maxFiles(1)
            ->visible(fn (?HasMedia $record): bool => (bool) $record?->hasMedia('cover'))
            ->helperText('A cover selected from the library takes precedence. Remove this file to clear the earlier cover.');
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
            ->filterMediaUsing(fn (Collection $media) => $media->reject(fn ($item) => $item->getCustomProperty('draft_removed') || $item->getCustomProperty('managed_news_gallery')))
            ->collection($collection)->disk('local')->visibility('private')
            ->image()->acceptedFileTypes(config('filament-editorjs.image_mime_types'))->maxSize(5120);
    }
}
