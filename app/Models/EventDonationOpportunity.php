<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class EventDonationOpportunity extends FundraisingInitiative
{
    protected $fillable = [
        'event_id', 'title', 'title_dv', 'description', 'description_dv', 'slug', 'target_amount',
        'currency', 'inquiry_deadline_at', 'cover_media_asset_id',
    ];

    protected function casts(): array
    {
        return [...parent::casts(), 'inquiry_deadline_at' => 'immutable_datetime'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class)->withTrashed();
    }

    public function deadline(): ?CarbonImmutable
    {
        return $this->inquiry_deadline_at;
    }

    public function routePrefix(): string
    {
        return 'event-opportunity';
    }

    public function routeParameters(): array
    {
        return ['eventSlug' => $this->event->slug, ...parent::routeParameters()];
    }

    protected function revisionFields(): array
    {
        return [...parent::revisionFields(), 'inquiry_deadline_at'];
    }

    protected function publicationErrors(array $snapshot): array
    {
        $errors = parent::publicationErrors($snapshot);
        if (! $this->event()->lockForUpdate()->first()?->isUpcomingPublication()) {
            $errors[] = 'Publish and schedule the related programme before publishing its donation opportunity.';
        }

        return $errors;
    }

    public function save(array $options = []): bool
    {
        if ($this->exists && $this->isDirty('event_id')) {
            throw ValidationException::withMessages(['event_id' => 'A donation opportunity stays with its original programme.']);
        }

        return parent::save($options);
    }
}
