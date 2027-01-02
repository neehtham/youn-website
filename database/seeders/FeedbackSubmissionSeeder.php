<?php

namespace Database\Seeders;

use App\Models\FeedbackSubmission;
use Illuminate\Database\Seeder;

class FeedbackSubmissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment(['local', 'testing'])) {
            FeedbackSubmission::factory()->count(3)->create();
        }
    }
}
