<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->softDeletes();
        });

        Schema::table('news', function (Blueprint $table): void {
            $table->dropForeign(['event_id']);
            $table->foreignId('event_id')->nullable()->change();
            $table->foreign('event_id')->references('id')->on('events')->nullOnDelete();
            $table->text('excerpt')->nullable();
            $table->boolean('needs_review')->default(false);
            $table->boolean('is_highlighted')->default(false);
        });
    }

    public function down(): void
    {
        if (DB::table('news')->whereNull('event_id')->exists() || DB::table('events')->whereNotNull('deleted_at')->exists()) {
            throw new RuntimeException('Reassign standalone news and restore removed events before rolling back.');
        }

        Schema::table('news', function (Blueprint $table): void {
            $table->dropForeign(['event_id']);
            $table->foreignId('event_id')->nullable(false)->change();
            $table->foreign('event_id')->references('id')->on('events')->cascadeOnDelete();
            $table->dropColumn(['excerpt', 'needs_review', 'is_highlighted']);
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
