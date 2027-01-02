<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donation_inquiries', function (Blueprint $table): void {
            $table->id();
            $table->string('type')->default('general');
            $this->submissionFields($table);
        });

        Schema::create('feedback_submissions', function (Blueprint $table): void {
            $table->id();
            $table->string('section_key')->index();
            $table->nullableMorphs('feedbackable');
            $table->text('source_url');
            $this->submissionFields($table);
        });
    }

    private function submissionFields(Blueprint $table): void
    {
        $table->string('name');
        $table->string('email');
        $table->text('message');
        $table->string('locale', 2);
        $table->string('status')->default('open')->index();
        $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamp('resolved_at')->nullable();
        $table->timestamp('email_sent_at')->nullable();
        $table->text('email_error')->nullable();
        $table->timestamps();
        $table->index('created_at');
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_submissions');
        Schema::dropIfExists('donation_inquiries');
    }
};
