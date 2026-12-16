<?php

use App\Models\Event;
use App\Models\News;
use App\Models\Page;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('languages', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('locale');
            $table->string('name');
            $table->string('local_name')->nullable();
            $table->string('flag');
            $table->boolean('is_rtl');
            $table->boolean('active');
            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('languages')->insert([
            ['code' => 'en', 'locale' => 'en', 'name' => 'English', 'local_name' => 'English', 'flag' => 'gb', 'is_rtl' => false, 'active' => true],
            ['code' => 'dv', 'locale' => 'dv', 'name' => 'Dhivehi', 'local_name' => 'ދިވެހި', 'flag' => 'mv', 'is_rtl' => true, 'active' => true],
        ]);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->nullable()->index();
            $table->timestamp('disabled_at')->nullable();
            $table->softDeletes();
        });
        DB::table('users')->where('is_content_admin', true)->update(['role' => 'admin']);

        Schema::create('publication_logs', function (Blueprint $table): void {
            $table->id();
            $table->morphs('publishable');
            $table->string('action');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->json('snapshot')->nullable();
            $table->timestamp('occurred_at');
        });

        foreach (['events', 'news', 'pages'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->jsonTranslatable();
                collect($table->getColumns())->firstWhere('name', 'lang')->default('en');
                $table->timestamp('published_at')->nullable()->index();
                $table->json('published_snapshot')->nullable();
                $table->boolean('has_pending_changes')->default(false);
            });
        }

        foreach ([Event::class, News::class, Page::class] as $model) {
            // The events table gains deleted_at in the subsequent CMS migration.
            $model::withoutGlobalScope(SoftDeletingScope::class)->whereNotNull('published_verified_at')->with('media')->eachById(function ($record): void {
                $record->forceFill([
                    'published_at' => $record->published_verified_at,
                    'published_snapshot' => $record->draftSnapshot(['en']),
                ])->saveQuietly();
            });
        }
    }

    public function down(): void
    {
        foreach (['events', 'news', 'pages'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropIndex(['published_at']);
                $table->dropColumn(['published_snapshot', 'published_at', 'has_pending_changes']);
                $table->dropJsonTranslatable();
            });
        }
        Schema::dropIfExists('publication_logs');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'disabled_at', 'deleted_at']);
        });
        Schema::dropIfExists('languages');
    }
};
