<?php

use App\Models\ContentDocument;
use App\Models\Page;
use Database\Seeders\EditorJsShowcaseSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('the bilingual showcase renders every enabled block and preserves edits on reseed', function () {
    $this->withoutVite();
    Storage::fake('local');
    $this->seed(EditorJsShowcaseSeeder::class);
    $page = Page::sole();
    $page->update(['title' => 'Work in progress']);
    $this->seed(EditorJsShowcaseSeeder::class);

    expect(Page::sole()->title)->toBe('Work in progress')
        ->and($page->getMedia('content_images'))->toHaveCount(1);
    $this->get('/admin/login')->assertOk()->assertSee('fonts/faruma.css');
    foreach (['en', 'dv'] as $locale) {
        $blocks = $page->published_snapshot['locales'][$locale]['content']['blocks'];
        expect(array_values(array_unique(array_column($blocks, 'type'))))->toEqualCanonicalizing(ContentDocument::BLOCK_TYPES);
        $this->get("/{$locale}/Pages/editorjs-showcase")->assertOk()->assertSee('fonts/faruma.css')
            ->assertInertia(fn (Assert $response) => $response->where('content.html', function (string $html) {
                expect($html)->toContain('<h2>', '<h3>', '<p>', '<img ', '<ol>', '<ul>', '<blockquote>', '<hr', '<a href=');

                return true;
            }));
    }
    $this->get('/content-media/'.$page->getFirstMedia('content_images')->uuid)->assertOk();
});
