<?php

namespace Database\Seeders;

use App\Models\DonationInquiry;
use Illuminate\Database\Seeder;

class DonationInquirySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment(['local', 'testing'])) {
            DonationInquiry::factory()->count(3)->create();
        }
    }
}
