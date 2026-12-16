<?php

namespace App\Providers;

use App\Filament\Forms\ContentBlockRenderer;
use App\Models\ContentDocument;
use App\Models\Event;
use App\Models\User;
use Athphane\FilamentEditorjs\FilamentEditorjs;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::morphMap([
            'events' => Event::class,
            'users' => User::class,
        ]);
        foreach (ContentDocument::BLOCK_TYPES as $type) {
            FilamentEditorjs::addRenderer(new ContentBlockRenderer($type));
        }

        Gate::define('publish-content', fn (User $user): bool => $user->isSuperAdmin());

        Vite::prefetch(concurrency: 3);
    }
}
