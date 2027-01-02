<?php

namespace App\Providers;

use App\Filament\Forms\ContentBlockRenderer;
use App\Models\ContentDocument;
use App\Models\Event;
use App\Models\User;
use Athphane\FilamentEditorjs\FilamentEditorjs;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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

        RateLimiter::for('visitor-submissions', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip())
            ->response(fn (Request $request, array $headers) => $request->inertia()
                ? back()->withErrors(['message' => $request->route('locale') === 'dv'
                    ? 'މިނިޓެއް ފަހުން އަލުން މަސައްކަތް ކުރައްވާ.'
                    : 'Please wait a minute before sending another message.'])
                : response('Too many submissions.', 429, $headers)));

        Vite::prefetch(concurrency: 3);
    }
}
