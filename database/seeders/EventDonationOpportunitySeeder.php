<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\EventDonationOpportunity;
use Illuminate\Database\Seeder;

class EventDonationOpportunitySeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $event = Event::published()->get()->first(fn (Event $event): bool => $event->isUpcomingPublication());
        if ($event && ! $event->donationOpportunities()->withTrashed()->whereSlug('workshop-showcase')->exists()) {
            EventDonationOpportunity::factory()->for($event)->create([
                'slug' => 'workshop-showcase', 'title' => 'Workshop sponsorship showcase',
            ]);
        }
    }
}
