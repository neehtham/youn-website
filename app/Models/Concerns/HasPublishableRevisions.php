<?php

namespace App\Models\Concerns;

use App\Models\ContentDocument;
use App\Models\Event;
use App\Models\News;
use App\Models\PublicationLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

trait HasPublishableRevisions
{
    public function initializeHasPublishableRevisions(): void
    {
        $this->mergeCasts(['published_snapshot' => 'array', 'published_at' => 'datetime', 'has_pending_changes' => 'boolean']);
    }

    public static function bootHasPublishableRevisions(): void
    {
        static::updating(function ($record): void {
            if ($record->published_snapshot !== null && $record->isDirty(['title', 'excerpt', 'content', 'translations', 'event_id'])) {
                $record->has_pending_changes = true;
            }

            if ($record->published_snapshot !== null && $record->isDirty('slug')) {
                throw ValidationException::withMessages(['slug' => 'Unpublish this item before changing its URL.']);
            }
        });
    }

    #[Scope]
    protected function published(Builder $query, ?string $locale = null): void
    {
        $query->where('published_at', '<=', now())->whereNotNull('published_snapshot');
        if ($locale !== null) {
            $query->whereNotNull('published_snapshot->locales->'.$locale.'->title');
        }
    }

    public function isPublished(): bool
    {
        return $this->published_snapshot !== null && ($this->published_at?->lte(now()) ?? false);
    }

    public function markPendingRevision(): void
    {
        if ($this->published_snapshot !== null && ! $this->has_pending_changes) {
            $this->forceFill(['has_pending_changes' => true])->saveQuietly();
        }
    }

    public function draftSnapshot(array $locales = ['en', 'dv']): array
    {
        $snapshot = ['event_id' => $this->event_id, 'locales' => []];
        foreach ($locales as $locale) {
            $snapshot['locales'][$locale] = [
                'title' => $this->translate('title', $locale, fallback: false),
                'excerpt' => ($this instanceof Event || $this instanceof News) ? $this->translate('excerpt', $locale, fallback: false) : null,
                'content' => ContentDocument::normalize($this->translate('content', $locale, fallback: false)),
            ];
        }

        $snapshot['cover'] = $this->getMedia('cover')->first(fn ($media) => ! $media->getCustomProperty('draft_removed'))?->uuid;
        $snapshot['gallery'] = $this->getMedia('gallery')
            ->reject(fn ($media) => $media->getCustomProperty('draft_removed'))
            ->map(fn ($media) => ['id' => $media->uuid, 'alt' => ['en' => $media->name, 'dv' => $media->getCustomProperty('alt_dv')]])
            ->values()->all();

        return $snapshot;
    }

    public function publish(User $actor): void
    {
        Gate::forUser($actor)->authorize('publish-content');
        DB::transaction(function () use ($actor): void {
            $record = static::query()->lockForUpdate()->findOrFail($this->getKey());
            $snapshot = $record->draftSnapshot();
            $errors = [];
            foreach ($snapshot['locales'] as $locale => $translation) {
                if (blank($translation['title']) || empty($translation['content']['blocks'])
                    || (($record instanceof Event || $record instanceof News) && blank($translation['excerpt']))) {
                    $errors[] = "Complete the required title, summary (for events and news) and body for {$locale}.";
                }
            }

            if ($record instanceof News && $record->event_id && ! $record->event()->lockForUpdate()->first()?->isPublished()) {
                $errors[] = 'Publish the related event first.';
            }

            if ($errors) {
                throw ValidationException::withMessages(['publication' => $errors]);
            }

            if ($record instanceof News) {
                $record->needs_review = false;
            }

            $action = $record->isPublished() ? 'republished' : 'published';
            $record->forceFill(['published_at' => now(), 'published_snapshot' => $snapshot, 'has_pending_changes' => false])->save();
            $record->logPublication($actor, $action, $snapshot);
        });
        $this->refresh();
    }

    public function unpublish(User $actor): void
    {
        Gate::forUser($actor)->authorize('publish-content');
        DB::transaction(function () use ($actor): void {
            $record = static::query()->lockForUpdate()->findOrFail($this->getKey());
            if ($record->published_snapshot === null) {
                return;
            }
            $record->logPublication($actor, 'unpublished', $record->published_snapshot);
            $record->forceFill(['published_at' => null, 'published_snapshot' => null, 'has_pending_changes' => false])->save();
        });
        $this->refresh();
    }

    private function logPublication(User $actor, string $action, array $snapshot): void
    {
        PublicationLog::create([
            'publishable_type' => $this->getMorphClass(), 'publishable_id' => $this->getKey(),
            'actor_id' => $actor->getKey(), 'action' => $action, 'snapshot' => $snapshot, 'occurred_at' => now(),
        ]);
    }
}
