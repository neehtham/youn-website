<?php

use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\News\Pages\CreateNews;
use App\Models\Event;
use App\Models\News;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->publisher = User::factory()->create(['role' => 'super_admin']);
    $this->editor = User::factory()->create(['role' => 'admin']);
    $this->story = [
        'title' => 'New workshop', 'slug' => 'workshop', 'excerpt' => 'Join the discussion.',
        'content' => ['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Workshop details']]]],
        'title_dv' => 'ވޯކްޝޮޕް', 'excerpt_dv' => 'ބައިވެރިވެލައްވާ.',
        'content_dv' => ['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'ތަފްސީލު']]]],
    ];
});

test('standalone news can be created from the panel and published in both languages', function () {
    $this->actingAs($this->editor);
    Livewire::test(CreateNews::class)->fillForm($this->story)->call('create')->assertHasNoFormErrors();
    $story = News::sole();
    expect($story->event_id)->toBeNull();
    $story->publish($this->publisher);
    $story->update(['excerpt' => 'Unpublished correction']);
    $this->get('/en/News')->assertInertia(fn (Assert $page) => $page->where('items.0.excerpt', 'Join the discussion.'));
    $this->get('/dv/News/workshop')->assertInertia(fn (Assert $page) => $page->where('content.excerpt', 'ބައިވެރިވެލައްވާ.'));
});

test('deleting an event preserves linked drafts and withdraws its public news for review', function () {
    $event = Event::create([...$this->story, 'starts_at' => now(), 'location' => 'Community hall', 'location_dv' => 'ހޯލް']);
    $draft = News::create([...$this->story, 'slug' => 'draft', 'event_id' => $event->id]);
    $story = News::create([...$this->story, 'event_id' => $event->id]);
    expect(fn () => $story->publish($this->publisher))->toThrow(ValidationException::class);

    $event->publish($this->publisher);
    $story->publish($this->publisher);
    $story->forceFill(['is_highlighted' => true])->save();
    $event->unpublish($this->publisher);

    $this->actingAs($this->editor);
    expect(fn () => $event->delete())->toThrow(AuthorizationException::class);
    expect($draft->refresh()->event_id)->toBe($event->id);
    $this->actingAs($this->publisher);
    Livewire::test(EditEvent::class, ['record' => $event->id])->callAction('delete');
    $this->assertSoftDeleted($event);

    foreach ([$draft, $story] as $record) {
        expect($record->refresh()->event_id)->toBeNull()
            ->and($record->published_at)->toBeNull()
            ->and($record->published_snapshot)->toBeNull()
            ->and($record->is_highlighted)->toBeFalse()
            ->and($record->needs_review)->toBeTrue();
    }
    $this->assertDatabaseHas('publication_logs', [
        'publishable_id' => $story->id, 'publishable_type' => $story->getMorphClass(),
        'action' => 'unpublished', 'actor_id' => $this->publisher->id,
    ]);
    $this->get('/News/workshop')->assertNotFound();
    expect(fn () => $story->publish($this->editor))->toThrow(AuthorizationException::class);
    $story->publish($this->publisher);
    expect($story->needs_review)->toBeFalse();
    $this->get('/News/workshop')->assertOk();
});

test('event removal also checks the live association when a pending draft is standalone', function () {
    $event = Event::create([...$this->story, 'starts_at' => now(), 'location' => 'Community hall', 'location_dv' => 'ހޯލް']);
    $event->publish($this->publisher);
    $story = News::create([...$this->story, 'event_id' => $event->id]);
    $story->publish($this->publisher);
    $story->update(['event_id' => null]);
    $event->unpublish($this->publisher);
    $this->actingAs($this->publisher);
    $event->delete();
    expect($story->refresh()->needs_review)->toBeTrue()->and($story->isPublished())->toBeFalse();
});

test('the foreign key preserves draft news on a physical event deletion', function () {
    $event = Event::create([...$this->story, 'starts_at' => now(), 'location' => 'Community hall', 'location_dv' => 'ހޯލް']);
    $story = News::create([...$this->story, 'event_id' => $event->id]);
    DB::table('events')->where('id', $event->id)->delete();
    expect($story->refresh()->event_id)->toBeNull();
});
