<?php

namespace Database\Seeders;

use App\Models\FundraisingCampaign;
use Illuminate\Database\Seeder;

class FundraisingCampaignSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || FundraisingCampaign::withTrashed()->whereSlug('fundraising-showcase')->exists()) {
            return;
        }

        FundraisingCampaign::factory()->create([
            'slug' => 'fundraising-showcase',
            'title' => 'Youth workshop fundraising showcase',
        ]);
    }
}
