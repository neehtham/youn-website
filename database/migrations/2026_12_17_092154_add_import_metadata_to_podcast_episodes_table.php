<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('podcast_episodes', function (Blueprint $table): void {
            $table->string('source_spotify_id', 22)->nullable()->unique();
            $table->string('source_youtube_id', 11)->nullable()->unique();
            $table->dateTime('source_released_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('podcast_episodes', function (Blueprint $table): void {
            $table->dropUnique(['source_spotify_id']);
            $table->dropUnique(['source_youtube_id']);
            $table->dropColumn(['source_spotify_id', 'source_youtube_id', 'source_released_at']);
        });
    }
};
