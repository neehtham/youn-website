<?php

use App\Http\Controllers\ContentMediaController;
use App\Http\Controllers\FundraisingController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\PodcastController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicContentController;
use App\Http\Controllers\VisitorSubmissionController;
use App\Http\Middleware\SetPublicLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$publicRoutes = function (): void {
    Route::get('/', [PublicContentController::class, 'home'])->name('home');
    Route::get('/About', [PublicContentController::class, 'about'])->name('about');
    Route::get('/Donate', [PublicContentController::class, 'donate'])->name('donate');
    Route::get('/Programes', [PublicContentController::class, 'events'])->name('event.index');
    Route::get('/Programes/{slug}', [PublicContentController::class, 'event'])->name('event.show');
    Route::get('/News', [PublicContentController::class, 'newsroom'])->name('news.index');
    Route::get('/News/{slug}', [PublicContentController::class, 'news'])->name('news.show');
    Route::get('/Podcast', [PodcastController::class, 'index'])->name('podcast.index');
    Route::get('/Podcast/{slug}', [PodcastController::class, 'show'])->name('podcast.show');
    Route::get('/Fundraising', [FundraisingController::class, 'index'])->name('fundraising.index');
    Route::get('/Fundraising/{slug}', [FundraisingController::class, 'show'])->name('fundraising.show');
    Route::get('/Fundraising/{slug}/proposal', [FundraisingController::class, 'proposal'])->name('fundraising.proposal');
    Route::get('/Programes/{eventSlug}/donation-opportunities/{slug}', [FundraisingController::class, 'show'])->name('event-opportunity.show');
    Route::get('/Programes/{eventSlug}/donation-opportunities/{slug}/proposal', [FundraisingController::class, 'proposal'])->name('event-opportunity.proposal');
    Route::get('/Gallery', GalleryController::class)->name('gallery.index');
    Route::get('/Gallery/{slug}', [GalleryController::class, 'show'])->name('gallery.show');
    Route::get('/Pages/{slug}', [PublicContentController::class, 'page'])->name('page.show');

    Route::middleware('throttle:visitor-submissions')->group(function (): void {
        Route::post('/Donate/inquiries', [VisitorSubmissionController::class, 'inquiry'])->name('inquiries.store');
        Route::post('/Fundraising/{slug}/inquiries', [FundraisingController::class, 'inquiry'])->name('fundraising.inquiry');
        Route::post('/Programes/{eventSlug}/donation-opportunities/{slug}/inquiries', [FundraisingController::class, 'inquiry'])->name('event-opportunity.inquiry');
        Route::post('/feedback/{section}/{slug?}', [VisitorSubmissionController::class, 'feedback'])->name('feedback.store');
    });
};

Route::middleware(SetPublicLocale::class)->group($publicRoutes);
Route::prefix('{locale}')->whereIn('locale', ['en', 'dv'])
    ->middleware(SetPublicLocale::class)->name('localized.')->group($publicRoutes);

Route::get('/content-preview/podcast_episodes/{id}/{locale}', [PodcastController::class, 'preview'])
    ->whereIn('locale', ['en', 'dv'])->middleware(['auth', SetPublicLocale::class]);

Route::get('/content-preview/gallery_albums/{id}/{locale}', [GalleryController::class, 'preview'])
    ->whereIn('locale', ['en', 'dv'])->middleware(['auth', SetPublicLocale::class]);

foreach (['fundraising_campaigns', 'event_donation_opportunities'] as $type) {
    Route::get('/content-preview/'.$type.'/{id}/{locale}', [FundraisingController::class, 'preview'])
        ->defaults('type', $type)->whereIn('locale', ['en', 'dv'])->middleware(['auth', SetPublicLocale::class]);
}

Route::get('/content-preview/{type}/{id}/{locale}/proposal', [FundraisingController::class, 'preview'])
    ->whereIn('type', ['fundraising_campaigns', 'event_donation_opportunities'])->whereIn('locale', ['en', 'dv'])
    ->middleware(['auth', SetPublicLocale::class])->name('fundraising.preview.proposal');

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
