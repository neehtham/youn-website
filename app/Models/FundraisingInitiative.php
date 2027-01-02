<?php

namespace App\Models;

use App\Models\Concerns\HasPublishableRevisions;
use App\Models\Concerns\TracksMediaAssetUsage;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Javaabu\Translatable\Contracts\JsonTranslatable;
use Javaabu\Translatable\JsonTranslatable\IsJsonTranslatable;
use ResourceBundle;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

abstract class FundraisingInitiative extends Model implements HasMedia, JsonTranslatable
{
    use HasFactory, HasPublishableRevisions, InteractsWithMedia, IsJsonTranslatable, SoftDeletes, TracksMediaAssetUsage;

    public const AMOUNT_RULES = ['required', 'numeric', 'regex:/^\d{1,12}(\.\d{1,2})?$/'];

    public const MAX_PROPOSAL_KB = 10240;

    protected $attributes = ['lang' => 'en', 'is_open' => true, 'current_amount_raised' => '0.00'];

    protected array $translatable = ['title', 'description'];

    protected function casts(): array
    {
        return ['target_amount' => 'decimal:2', 'current_amount_raised' => 'decimal:2', 'is_open' => 'boolean'];
    }

    abstract public function deadline(): ?CarbonImmutable;

    abstract public function routePrefix(): string;

    public function routeParameters(): array
    {
        return ['slug' => $this->slug];
    }

    public function publicUrl(string $locale, string $action = 'show'): string
    {
        return route('localized.'.$this->routePrefix().'.'.$action, [
            'locale' => $locale, ...$this->routeParameters(),
        ], absolute: false);
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'cover_media_asset_id');
    }

    public function progressLogs(): MorphMany
    {
        return $this->morphMany(FundraisingProgressLog::class, 'fundraisable');
    }

    public static function currencyOptions(): array
    {
        return once(static function (): array {
            $bundle = ResourceBundle::create('en', 'ICUDATA-curr')->get('Currencies');
            $options = [];
            foreach ($bundle as $code => $labels) {
                if ($code !== 'XXX') {
                    $options[$code] = $code.' · '.$labels->get(1);
                }
            }
            ksort($options);

            return $options;
        });
    }

    public function registerMediaCollections(): void
    {
        foreach (['en', 'dv'] as $locale) {
            $this->addMediaCollection('proposal_'.$locale)->useDisk('local')->acceptsMimeTypes(['application/pdf']);
        }
    }

    public function proposal(array $snapshot, string $locale): ?Media
    {
        $uuid = $snapshot['proposals'][$locale] ?? null;
        $media = $uuid ? $this->getMedia('proposal_'.$locale)->firstWhere('uuid', $uuid) : null;

        return $media?->mime_type === 'application/pdf' && $media->disk === 'local' ? $media : null;
    }

    public function draftSnapshot(): array
    {
        $snapshot = [
            'locales' => [],
            'target_amount' => $this->target_amount,
            'currency' => $this->currency,
            'ends_at' => $this->deadline()?->toIso8601String(),
            'cover' => $this->cover?->snapshot(),
            'proposals' => [],
        ];

        foreach (['en', 'dv'] as $locale) {
            $snapshot['locales'][$locale] = [
                'title' => $this->translate('title', $locale, fallback: false),
                'description' => $this->translate('description', $locale, fallback: false),
            ];
            $snapshot['proposals'][$locale] = $this->getMedia('proposal_'.$locale)
                ->first(fn (Media $media): bool => ! $media->getCustomProperty('draft_removed'))?->uuid;
        }

        return $snapshot;
    }

    protected function publicationErrors(array $snapshot): array
    {
        $errors = [];
        $amount = Validator::make(['amount' => $snapshot['target_amount']], ['amount' => [...self::AMOUNT_RULES, 'min:0.01']]);
        if ($amount->fails() || ! isset(self::currencyOptions()[$snapshot['currency']])) {
            $errors[] = 'Enter a positive target and select a currency.';
        }
        if (! $this->deadline()) {
            $errors[] = 'Set the inquiry deadline.';
        }

        foreach ($snapshot['locales'] as $locale => $copy) {
            $hasDescription = is_array($copy['description']) ? filled($copy['description']['blocks'] ?? []) : filled($copy['description']);
            if (blank($copy['title']) || ! $hasDescription) {
                $errors[] = "Add a title and description for {$locale}.";
            }
            $proposal = $this->proposal($snapshot, $locale);
            if (! $proposal || ! Storage::disk('local')->exists($proposal->getPathRelativeToRoot())) {
                $errors[] = "Upload a PDF proposal for {$locale}.";
            }
        }

        $assetIds = collect($this->publishedMediaIds($snapshot))->flatten()->filter()->unique();
        $assets = $assetIds->isEmpty() ? collect() : MediaAsset::with('media')->whereKey($assetIds->all())->get();
        if ($assets->count() !== $assetIds->count() || $assets->contains(fn (MediaAsset $asset): bool => ! $asset->isReadyForPublication())) {
            $errors[] = 'All library images need a file and complete bilingual metadata.';
        }

        return $errors;
    }

    protected function revisionFields(): array
    {
        return ['description', 'target_amount', 'currency', 'cover_media_asset_id'];
    }

    protected function publishedMediaIds(array $snapshot): array
    {
        return ['cover' => array_filter([$snapshot['cover']['id'] ?? null])];
    }

    public function save(array $options = []): bool
    {
        return DB::transaction(function () use ($options): bool {
            $syncCover = ! $this->exists || $this->isDirty('cover_media_asset_id');
            $syncPublication = $this->isDirty('published_snapshot');
            if ($this->exists && $this->isDirty('currency')) {
                $stored = static::lockForUpdate()->findOrFail($this->id);
                if ($stored->published_snapshot !== null || (float) $stored->current_amount_raised > 0) {
                    throw ValidationException::withMessages(['currency' => 'Unpublish the initiative and clear the verified amount before changing the currency.']);
                }
            }
            if (! parent::save($options)) {
                return false;
            }
            if ($syncCover) {
                $this->syncMediaUsages('draft', 'cover', [$this->cover_media_asset_id]);
            }
            if ($syncPublication) {
                foreach ($this->publishedMediaIds($this->published_snapshot ?? []) as $context => $ids) {
                    $this->syncMediaUsages('published', $context, $ids);
                }
            }

            return true;
        });
    }

    public function delete(): ?bool
    {
        if (! $this->exists) {
            return null;
        }

        return DB::transaction(function (): ?bool {
            $initiative = static::lockForUpdate()->findOrFail($this->id);
            if ($initiative->published_snapshot !== null) {
                throw ValidationException::withMessages(['publication' => 'Unpublish this initiative before deleting it.']);
            }
            $initiative->update(['cover_media_asset_id' => null]);
            $initiative->clearDraftMedia();
            $initiative->usages()->delete();

            return parent::delete();
        }, attempts: 3);
    }

    protected function clearDraftMedia(): void {}

    public function setOpen(User $actor, bool $open): void
    {
        $this->authorizeEditor($actor);
        DB::transaction(function () use ($open): void {
            $initiative = static::lockForUpdate()->findOrFail($this->id);
            $deadline = $initiative->published_snapshot['ends_at'] ?? $initiative->deadline();
            if ($open && (! $deadline || CarbonImmutable::parse($deadline)->lte(now()))) {
                throw ValidationException::withMessages(['is_open' => 'Set a future deadline and publish it if the initiative is live before reopening.']);
            }
            if ($open && $initiative instanceof EventDonationOpportunity && ! $initiative->event()->lockForUpdate()->first()?->isUpcomingPublication()) {
                throw ValidationException::withMessages(['is_open' => 'Reopening requires a published upcoming programme.']);
            }
            $initiative->forceFill(['is_open' => $open])->save();
        }, attempts: 3);
        $this->refresh();
    }

    public function updateVerifiedAmount(User $actor, string $amount): void
    {
        $this->authorizeEditor($actor);
        Validator::validate(['amount' => $amount], ['amount' => self::AMOUNT_RULES]);

        DB::transaction(function () use ($actor, $amount): void {
            $initiative = static::lockForUpdate()->findOrFail($this->id);
            if (! isset(self::currencyOptions()[$initiative->currency])) {
                throw ValidationException::withMessages(['amount' => 'Set an initiative currency before recording a verified amount.']);
            }

            $previous = $initiative->current_amount_raised;
            $initiative->current_amount_raised = $amount;
            if ($initiative->current_amount_raised === $previous) {
                return;
            }
            $initiative->save();
            $initiative->progressLogs()->create([
                'previous_amount' => $previous,
                'new_amount' => $initiative->current_amount_raised,
                'currency' => $initiative->currency,
                'changed_by' => $actor->id,
            ]);
        }, attempts: 3);
        $this->refresh();
    }

    private function authorizeEditor(User $actor): void
    {
        if (! $actor->canEditContent()) {
            throw new AuthorizationException;
        }
    }

    public function publicStatus(): string
    {
        $snapshot = $this->published_snapshot;
        if (! $this->isPublished() || ! $this->is_open || ! isset($snapshot['ends_at']) || CarbonImmutable::parse($snapshot['ends_at'])->lte(now())) {
            return 'closed';
        }
        if ($this instanceof EventDonationOpportunity && ! $this->event?->isUpcomingPublication()) {
            return 'closed';
        }
        if (isset($snapshot['starts_at']) && CarbonImmutable::parse($snapshot['starts_at'])->isFuture()) {
            return 'scheduled';
        }

        return 'open';
    }

    public function publicDetails(array $snapshot, string $locale, bool $preview = false, bool $summary = false): array
    {
        $copy = $snapshot['locales'][$locale];
        $target = (float) $snapshot['target_amount'];
        $amount = (float) $this->current_amount_raised;
        $timezone = app(GeneralSettings::class)->timezone;
        $date = fn (?string $value): ?string => $value ? CarbonImmutable::parse($value)->setTimezone($timezone)->toIso8601String() : null;
        $image = fn (array $image): array => [
            'url' => MediaAsset::deliveryUrl($image['uuid']),
            'alt' => $image['alt'][$locale] ?? '',
            'caption' => $image['caption'][$locale] ?? null,
        ];
        $status = $preview ? 'preview' : $this->publicStatus();

        return [
            'title' => $copy['title'],
            'url' => $this->publicUrl($locale),
            'target_amount' => $snapshot['target_amount'],
            'current_amount_raised' => $this->current_amount_raised,
            'currency' => $snapshot['currency'],
            'percentage' => $target > 0 ? $amount / $target * 100 : 0,
            'target_reached' => $target > 0 && $amount >= $target,
            'status' => $status,
            'starts_at' => $date($snapshot['starts_at'] ?? null),
            'ends_at' => $date($snapshot['ends_at']),
            'cover' => $snapshot['cover'] ? $image($snapshot['cover']) : null,
            'proposal_url' => isset($snapshot['proposals'][$locale]) ? ($preview
                ? route('fundraising.preview.proposal', [$this->getTable(), $this->id, $locale], absolute: false)
                : $this->publicUrl($locale, 'proposal')) : null,
            'inquiry_url' => $status === 'open' ? $this->publicUrl($locale, 'inquiry') : null,
            ...($summary ? [] : [
                'description' => $copy['description'] === null || is_array($copy['description']) ? null : $copy['description'],
                'html' => is_array($copy['description']) ? ContentDocument::render($this, $copy['description']) : null,
                'images' => array_map($image, $snapshot['images'] ?? []),
            ]),
        ];
    }
}
