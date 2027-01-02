<?php

use App\Filament\Resources\DonationInquiries\Pages\ManageDonationInquiries;
use App\Filament\Resources\FeedbackSubmissions\Pages\ManageFeedbackSubmissions;
use App\Http\Middleware\HandleInertiaRequests;
use App\Mail\VisitorMessage;
use App\Models\DonationInquiry;
use App\Models\Event;
use App\Models\FeedbackSubmission;
use App\Models\News;
use App\Models\Page;
use App\Models\User;
use App\Settings\DonationSettings;
use App\Settings\FeedbackSettings;
use App\Settings\GeneralSettings;
use Database\Seeders\PodcastShowcaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    config(['inertia.pages.paths' => [resource_path('js/Pages')]]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->visitor = ['name' => 'A visitor', 'email' => 'visitor@example.org', 'message' => 'A private message'];
    $donations = app(DonationSettings::class);
    $donations->donations_inbox_email = 'donations@example.org';
    $donations->inquiry_response_time_text = ['en' => 'Within two days', 'dv' => 'ދެ ދުވަސް'];
    $donations->save();
    $feedback = app(FeedbackSettings::class);
    $feedback->feedback_inbox_email = 'feedback@example.org';
    $feedback->save();
    Mail::fake();
});

test('general inquiries are private and show the configured response time once', function (string $prefix, string $locale, string $responseTime) {
    $url = $prefix.'/Donate';
    $this->get($url)->assertOk()->assertDontSee('donations@example.org')->assertDontSee($responseTime)
        ->assertInertia(fn (Assert $page) => $page->where('inquiryUrl', $url.'/inquiries')->where('inquiryReceived', null));

    $this->post($url.'/inquiries', [...$this->visitor, 'status' => 'resolved', 'type' => 'campaign', 'locale' => 'fake'])
        ->assertStatus(303)->assertRedirect($url);
    $inquiry = DonationInquiry::sole();
    expect($inquiry->type)->toBe('general')->and($inquiry->locale)->toBe($locale)
        ->and($inquiry->status)->toBe('open')->and($inquiry->email_sent_at)->not->toBeNull()
        ->and($inquiry->email_error)->toBeNull();
    Mail::assertSent(VisitorMessage::class, fn (VisitorMessage $mail) => $mail->hasTo('donations@example.org') && $mail->submission->is($inquiry));
    (new VisitorMessage($inquiry))->assertSeeInHtml($inquiry->name)->assertSeeInHtml($inquiry->email)
        ->assertSeeInHtml($inquiry->message)->assertSeeInHtml($inquiry->created_at->toIso8601String());
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('inquiryReceived', $responseTime))
        ->assertDontSee($inquiry->message)->assertDontSee($inquiry->email);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('inquiryReceived', null));
    expect(DonationInquiry::count())->toBe(1);
    Mail::assertSentCount(1);
})->with([['', 'en', 'Within two days'], ['/en', 'en', 'Within two days'], ['/dv', 'dv', 'ދެ ދުވަސް']]);

test('invalid and automated submissions are rejected in the selected language', function () {
    $this->from('/dv/Donate')->post('/dv/Donate/inquiries', ['email' => 'broken'])
        ->assertSessionHasErrors(['name', 'email' => 'ރަނގަޅު އީމެއިލް އެޑްރެހެއް ލިޔުއްވާ.', 'message'])
        ->assertSessionMissing('inquiryReceived');
    $this->post('/Donate/inquiries', [...$this->visitor, 'website' => 'spam'])->assertSessionHasErrors('website');
    $this->post('/en/feedback/home', [...$this->visitor, 'message' => str_repeat('x', 5001)])->assertSessionHasErrors('message');
    expect(DonationInquiry::count())->toBe(0)->and(FeedbackSubmission::count())->toBe(0);
    Mail::assertNothingSent();
});

test('throttling covers both forms and both languages', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post('/Donate/inquiries', [])->assertSessionHasErrors('name');
    }
    $this->post('/dv/feedback/home', $this->visitor)->assertTooManyRequests();
    $this->from('/en/Donate')->withHeader('X-Inertia', 'true')->post('/en/Donate/inquiries', $this->visitor)
        ->assertRedirect('/en/Donate')->assertSessionHasErrors('message');
    Mail::assertNothingSent();
});

test('delivery failure preserves the saved inquiry without exposing the error', function () {
    Mail::shouldReceive('to')->once()->with('donations@example.org')->andReturnSelf();
    Mail::shouldReceive('send')->once()->andReturnUsing(function (VisitorMessage $mail): void {
        expect(DonationInquiry::sole()->is($mail->submission))->toBeTrue();
        throw new RuntimeException('Transport unavailable');
    });
    $this->post('/en/Donate/inquiries', $this->visitor)->assertRedirect('/en/Donate');
    $record = DonationInquiry::sole();
    expect($record->email_error)->toContain('Transport unavailable')->and($record->email_sent_at)->toBeNull();
    $this->get('/en/Donate')->assertDontSee('Transport unavailable')->assertDontSee($record->email);
});

test('section feedback checks the current switch and derives the source from the route', function (string $section, string $url) {
    $endpoint = '/dv/feedback/'.$section;
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('feedbackUrl', null));
    $this->post($endpoint, $this->visitor)->assertNotFound();

    $settings = app(GeneralSettings::class);
    $settings->feedback_enabled_sections[$section] = true;
    $settings->save();
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('feedbackUrl', $endpoint));
    $this->post($endpoint, [...$this->visitor, 'source_url' => 'https://invalid.example', 'feedbackable_id' => 12])
        ->assertStatus(303)->assertRedirect($url);
    $feedback = FeedbackSubmission::sole();
    expect($feedback->section_key)->toBe($section)->and($feedback->locale)->toBe('dv')
        ->and($feedback->source_url)->toBe($url)->and($feedback->feedbackable_id)->toBeNull();
    Mail::assertSent(VisitorMessage::class, fn (VisitorMessage $mail) => $mail->hasTo('feedback@example.org') && $mail->submission->is($feedback));
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('feedbackReceived', true))
        ->assertDontSee('feedback@example.org')->assertDontSee($feedback->message);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('feedbackReceived', false));
    $settings->feedback_enabled_sections[$section] = false;
    $settings->save();
    $this->post($endpoint, $this->visitor)->assertNotFound();
    expect(FeedbackSubmission::count())->toBe(1);
    Mail::assertSentCount(1);
})->with([
    ['home', '/dv'], ['about', '/dv/About'], ['news', '/dv/News'], ['events', '/dv/Programes'],
    ['donate', '/dv/Donate'], ['podcast', '/dv/Podcast'], ['gallery', '/dv/Gallery'],
]);

test('only the published item switch allows feedback and previous submissions survive withdrawal', function (string $model, string $section, string $path) {
    $publisher = User::factory()->create(['role' => 'super_admin']);
    $body = ['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Content']]]];
    $record = $model::create([
        'title' => 'Example', 'title_dv' => 'ނަން', 'slug' => 'example', 'content' => $body, 'content_dv' => $body,
        ...($model === Event::class ? ['starts_at' => now(), 'location' => 'Hall', 'location_dv' => 'ހޯލް'] : []),
        ...($model === Page::class ? [] : ['excerpt' => 'Intro', 'excerpt_dv' => 'ޚުލާޞާ']),
    ]);
    $endpoint = "/en/feedback/{$section}/example";
    $url = "/en/{$path}/example";
    $record->publish($publisher);
    $record->update(['feedback_enabled' => true]);
    expect($record->has_pending_changes)->toBeTrue();
    $this->post($endpoint, $this->visitor)->assertNotFound();
    $record->publish($publisher);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('feedbackUrl', $endpoint));
    $record->update(['feedback_enabled' => false]);
    $this->post($endpoint, $this->visitor)->assertRedirect($url);
    expect(FeedbackSubmission::sole()->feedbackable->is($record))->toBeTrue();
    $record->publish($publisher);
    $this->post($endpoint, $this->visitor)->assertNotFound();
    $record->update(['feedback_enabled' => true]);
    $record->publish($publisher);
    $record->unpublish($publisher);
    $this->post($endpoint, $this->visitor)->assertNotFound();
    expect(FeedbackSubmission::count())->toBe(1);
})->with([[News::class, 'news', 'News'], [Event::class, 'events', 'Programes'], [Page::class, 'pages', 'Pages']]);

test('submission lists are private', function (string $path) {
    $this->get($path)->assertRedirect('/admin/login');
    $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'admin', 'disabled_at' => now()]))->get($path)->assertForbidden();
})->with(['/admin/donation-inquiries', '/admin/feedback-submissions']);

test('editors can read, filter, resolve and reopen retained messages', function (string $role) {
    $editor = User::factory()->create(['role' => $role]);
    $this->actingAs($editor);
    $inquiry = DonationInquiry::factory()->create(['email_error' => 'Delivery failed']);
    $inbox = Livewire::test(ManageDonationInquiries::class)->assertCanSeeTableRecords([$inquiry])
        ->mountTableAction('view', $inquiry);
    $inbox->assertTableActionDataSet(['message' => $inquiry->message, 'email_error' => 'Delivery failed']);
    $inbox->unmountTableAction()->callTableAction('resolve', $inquiry);
    expect($inquiry->refresh()->status)->toBe('resolved')->and($inquiry->resolved_by)->toBe($editor->id)
        ->and($inquiry->resolved_at)->not->toBeNull();

    $feedback = FeedbackSubmission::factory()->create(['locale' => 'dv', 'source_url' => '/dv']);
    $other = FeedbackSubmission::factory()->create(['created_at' => now()->subDays(3)]);
    Livewire::test(ManageFeedbackSubmissions::class)->assertCanSeeTableRecords([$feedback, $other], inOrder: true)
        ->filterTable('section_key', 'home')->filterTable('locale', 'dv')->filterTable('source_url', '/dv')
        ->filterTable('submitted', ['date' => now('Indian/Maldives')->toDateString()])
        ->assertCanSeeTableRecords([$feedback])->assertCanNotSeeTableRecords([$other])
        ->callTableAction('resolve', $feedback)->filterTable('status', 'resolved')
        ->assertCanSeeTableRecords([$feedback])->callTableAction('reopen', $feedback);
    expect($feedback->refresh()->status)->toBe('open')->and($feedback->resolved_at)->toBeNull()->and($feedback->resolved_by)->toBeNull();
})->with(['admin', 'super_admin']);

test('a missing inbox retains submissions and never claims a delivery', function () {
    $settings = app(DonationSettings::class);
    $settings->donations_inbox_email = null;
    $settings->inquiry_response_time_text = ['en' => '', 'dv' => ''];
    $settings->save();

    $this->post('/Donate/inquiries', $this->visitor)->assertRedirect('/Donate');
    $this->get('/Donate')->assertInertia(fn (Assert $page) => $page->where('inquiryReceived', ''))
        ->assertDontSee('No inbox configured.');
    expect(DonationInquiry::sole()->email_error)->toBe('No inbox configured.')
        ->and(DonationInquiry::sole()->email_sent_at)->toBeNull();
    Mail::assertNothingSent();
});

test('the published donation page supports inquiries and section feedback together', function () {
    $publisher = User::factory()->create(['role' => 'super_admin']);
    $body = ['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Details']]]];
    $page = Page::create(['slug' => 'donate', 'title' => 'Donate', 'title_dv' => 'އެހީ', 'content' => $body, 'content_dv' => $body]);
    $page->publish($publisher);
    $settings = app(GeneralSettings::class);
    $settings->feedback_enabled_sections = [...$settings->feedback_enabled_sections, 'donate' => true];
    $settings->save();
    $this->get('/dv/Donate')->assertInertia(fn (Assert $page) => $page->component('web/program')
        ->where('feedbackUrl', '/dv/feedback/donate')->where('inquiryUrl', '/dv/Donate/inquiries'));
    $this->from('/dv/Donate')->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Error-Bag' => 'inquiry'])
        ->post('/dv/Donate/inquiries', [])->assertRedirect('/dv/Donate');
    $this->withHeader('X-Inertia-Version', app(HandleInertiaRequests::class)->version(request()) ?? '')
        ->get('/dv/Donate')->assertOk()->assertJsonPath('props.errors.inquiry.name', 'ނަން ލިޔުއްވާ.');
});

test('published episodes accept feedback independently of the podcast listing', function () {
    Storage::fake('local');
    User::factory()->create(['role' => 'admin']);
    $this->seed(PodcastShowcaseSeeder::class);
    $this->get('/dv/Podcast/finding-your-voice')->assertInertia(fn (Assert $page) => $page
        ->where('feedbackUrl', '/dv/feedback/podcast/finding-your-voice'));
    $this->post('/dv/feedback/podcast', $this->visitor)->assertNotFound();
    $this->post('/dv/feedback/podcast/meeting-the-team', $this->visitor)->assertNotFound();
    $this->post('/dv/feedback/podcast/questions-from-listeners', $this->visitor)->assertNotFound();
    $this->post('/dv/feedback/podcast/finding-your-voice', $this->visitor)->assertRedirect('/dv/Podcast/finding-your-voice');
    expect(FeedbackSubmission::sole()->feedbackable->slug)->toBe('finding-your-voice');
});
