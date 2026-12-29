<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('alt_text');
            $table->text('caption')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->jsonTranslatable();
            $table->timestamps();
        });

        Schema::create('media_asset_usages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('media_asset_id')->constrained()->restrictOnDelete();
            $table->morphs('usable');
            $table->string('context', 32);
            $table->string('state', 16);
            $table->unique(['usable_type', 'usable_id', 'context', 'state', 'media_asset_id'], 'unique_asset_usage');
            $table->timestamps();
        });

        Schema::create('podcast_episodes', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description');
            $table->foreignId('cover_media_asset_id')->constrained('media_assets')->restrictOnDelete();
            $table->string('youtube_url', 2048);
            $table->string('spotify_url', 2048);
            $table->boolean('feedback_enabled')->default(false);
            $table->jsonTranslatable();
            $table->timestamp('published_at')->nullable()->index();
            $table->json('published_snapshot')->nullable();
            $table->boolean('has_pending_changes')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('podcast_episodes');
        Schema::dropIfExists('media_asset_usages');
        Schema::dropIfExists('media_assets');
    }
};
