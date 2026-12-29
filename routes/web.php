<?php

use App\Http\Controllers\ContentMediaController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\PodcastController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicContentController;
use App\Http\Middleware\SetPublicLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(SetPublicLocale::class)->group(function (): void {
    Route::get('/', [PublicContentController::class, 'home'])->name('home');
    Route::get('/About', [PublicContentController::class, 'about'])->name('about');
    Route::get('/Donate', [PublicContentController::class, 'donate'])->name('donate');
    Route::get('/Programes', [PublicContentController::class, 'events'])->name('event.index');
    Route::get('/Programes/{slug}', [PublicContentController::class, 'event'])->name('event.show');
    Route::get('/News', [PublicContentController::class, 'newsroom'])->name('news.index');
    Route::get('/News/{slug}', [PublicContentController::class, 'news'])->name('news.show');
    Route::get('/Podcast', [PodcastController::class, 'index'])->name('podcast.index');
    Route::get('/Podcast/{slug}', [PodcastController::class, 'show'])->name('podcast.show');
    Route::get('/Gallery', GalleryController::class)->name('gallery.index');
    Route::get('/Pages/{slug}', [PublicContentController::class, 'page'])->name('page.show');
});

Route::prefix('{locale}')->whereIn('locale', ['en', 'dv'])
    ->middleware(SetPublicLocale::class)->name('localized.')->group(function (): void {
        Route::get('/', [PublicContentController::class, 'home'])->name('home');
        Route::get('/About', [PublicContentController::class, 'about'])->name('about');
        Route::get('/Donate', [PublicContentController::class, 'donate'])->name('donate');
        Route::get('/Programes', [PublicContentController::class, 'events'])->name('event.index');
        Route::get('/Programes/{slug}', [PublicContentController::class, 'event'])->name('event.show');
        Route::get('/News', [PublicContentController::class, 'newsroom'])->name('news.index');
        Route::get('/News/{slug}', [PublicContentController::class, 'news'])->name('news.show');
        Route::get('/Podcast', [PodcastController::class, 'index'])->name('podcast.index');
        Route::get('/Podcast/{slug}', [PodcastController::class, 'show'])->name('podcast.show');
        Route::get('/Gallery', GalleryController::class)->name('gallery.index');
        Route::get('/Pages/{slug}', [PublicContentController::class, 'page'])->name('page.show');
    });

Route::get('/content-preview/podcast_episodes/{id}/{locale}', [PodcastController::class, 'preview'])
    ->whereIn('locale', ['en', 'dv'])->middleware(['auth', SetPublicLocale::class]);

Route::get('/content-preview/{type}/{id}/{locale}', [PublicContentController::class, 'preview'])
    ->whereIn('locale', ['en', 'dv'])->middleware(['auth', SetPublicLocale::class])->name('content.preview');

Route::get('/site-logo/{filename}', [ContentMediaController::class, 'logo'])->name('website.logo');
Route::get('/media-assets/{uuid}', [ContentMediaController::class, 'asset'])->whereUuid('uuid')->name('media.asset');
Route::get('/content-media/{uuid}', ContentMediaController::class)->whereUuid('uuid')->name('content.media');

Route::get('/dashboard', fn (Request $request) => redirect()->route(
    $request->user()->canEditContent() ? 'filament.admin.pages.dashboard' : 'home',
))->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
