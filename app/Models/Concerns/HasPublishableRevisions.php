<?php

namespace App\Models\Concerns;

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
            if ($record->published_snapshot !== null && $record->isDirty(['title', 'translations', ...$record->revisionFields()])) {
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

    public function publish(User $actor): void
    {
        Gate::forUser($actor)->authorize('publish-content');
        DB::transaction(function () use ($actor): void {
            $record = static::query()->lockForUpdate()->findOrFail($this->getKey());
            $action = $record->isPublished() ? 'republished' : 'published';
            $record->publishSnapshot($record->draftSnapshot(), $actor, $action);
        }, attempts: 3);
        $this->refresh();
    }

    protected function publishSnapshot(array $snapshot, ?User $actor, string $action): void
    {
        $errors = $this->publicationErrors($snapshot);
        if ($errors) {
            throw ValidationException::withMessages(['publication' => $errors]);
        }

        if ($this instanceof News) {
            $this->needs_review = false;
        }

        $this->forceFill(['published_at' => now(), 'published_snapshot' => $snapshot, 'has_pending_changes' => false])->save();
        if ($this instanceof News) {
            $this->syncHighlight($snapshot['highlight_ends_at'] ?? null);
        }
        $this->logPublication($actor, $action, $snapshot);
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
            if ($record instanceof News) {
                $record->syncHighlight(null);
            }
        }, attempts: 3);
        $this->refresh();
    }

    private function logPublication(?User $actor, string $action, array $snapshot): void
    {
        PublicationLog::create([
            'publishable_type' => $this->getMorphClass(), 'publishable_id' => $this->getKey(),
            'actor_id' => $actor?->getKey(), 'action' => $action, 'snapshot' => $snapshot, 'occurred_at' => now(),
        ]);
    }
}
