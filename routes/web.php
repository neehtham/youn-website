<?php

use App\Http\Controllers\ContentMediaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicContentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicContentController::class, 'home'])->name('home');
Route::get('/About', [PublicContentController::class, 'about'])->name('about');
Route::get('/Donate', [PublicContentController::class, 'donate'])->name('donate');
Route::get('/Programes', [PublicContentController::class, 'events'])->name('event.index');
Route::get('/Programes/{slug}', [PublicContentController::class, 'event'])->name('event.show');
Route::get('/News', [PublicContentController::class, 'newsroom'])->name('news.index');
Route::get('/News/{slug}', [PublicContentController::class, 'news'])->name('news.show');
Route::get('/Pages/{slug}', [PublicContentController::class, 'page'])->name('page.show');
Route::get('/content-media/{uuid}', ContentMediaController::class)->whereUuid('uuid')->name('content.media');

Route::get('/dashboard', fn (Request $request) => redirect()->route(
    $request->user()->is_content_admin ? 'filament.admin.pages.dashboard' : 'home',
))->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
