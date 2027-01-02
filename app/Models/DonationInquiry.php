<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonationInquiry extends VisitorSubmission
{
    use HasFactory;

    public const TYPES = ['general' => 'General', 'campaign' => 'Campaign', 'event_opportunity' => 'Event opportunity'];

    protected $attributes = ['type' => 'general', 'status' => 'open'];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(FundraisingCampaign::class, 'fundraising_campaign_id')->withTrashed();
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(EventDonationOpportunity::class, 'event_donation_opportunity_id')->withTrashed();
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class)->withTrashed();
    }

    public function associateInitiative(FundraisingInitiative $initiative, string $locale): void
    {
        $this->initiative_title = $initiative->published_snapshot['locales'][$locale]['title'];
        if ($initiative instanceof EventDonationOpportunity) {
            $this->type = 'event_opportunity';
            $this->opportunity()->associate($initiative);
            $this->event()->associate($initiative->event);
            $this->event_title = $initiative->event->published_snapshot['locales'][$locale]['title'];
        } else {
            $this->type = 'campaign';
            $this->campaign()->associate($initiative);
        }
    }
}
