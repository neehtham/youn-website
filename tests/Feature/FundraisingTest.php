<?php

use App\Filament\Resources\DonationInquiries\Pages\ManageDonationInquiries;
use App\Filament\Resources\EventDonationOpportunities\Pages\CreateEventDonationOpportunity;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\FundraisingCampaigns\Pages\CreateFundraisingCampaign;
use App\Filament\Resources\FundraisingCampaigns\Pages\EditFundraisingCampaign;
use App\Mail\VisitorMessage;
use App\Models\DonationInquiry;
use App\Models\Event;
use App\Models\EventDonationOpportunity;
use App\Models\FeedbackSubmission;
use App\Models\FundraisingCampaign;
use App\Models\FundraisingInitiative;
use App\Models\FundraisingProgressLog;
use App\Models\MediaAsset;
use App\Models\User;
use App\Settings\DonationSettings;
use App\Settings\FeedbackSettings;
use App\Settings\GeneralSettings;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    config(['inertia.pages.paths' => [resource_path('js/Pages')]]);
    $this->travelTo(now()->startOfMinute());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->editor = User::factory()->create(['role' => 'admin']);
    $this->publisher = User::factory()->create(['role' => 'super_admin']);
    $this->visitor = ['name' => 'A visitor', 'email' => 'visitor@example.org', 'message' => 'How can we contribute?'];
    $donation = app(DonationSettings::class);
    $donation->donations_inbox_email = 'donations@example.org';
    $donation->inquiry_response_time_text = ['en' => 'Within two days', 'dv' => 'ދެ ދުވަސް'];
    $donation->save();
    Storage::fake('local');
    Mail::fake();
});

function fundraisingAsset(User $uploader, string $label = 'Volunteers'): MediaAsset
{
    $asset = new MediaAsset(['alt_text' => $label, 'alt_text_dv' => 'ވޮލަންޓިއަރު']);
    $asset->uploaded_by = $uploader->id;
    $asset->save();
    $asset->addMedia(UploadedFile::fake()->image('cover.png'))->toMediaCollection('asset');

    return $asset;
}

function fundraisingPdf(string $label): UploadedFile
{
    return UploadedFile::fake()->createWithContent($label.'.pdf', "%PDF-1.4\n".$label);
}

function addFundraisingProposals(FundraisingInitiative $initiative): void
{
    foreach (['en', 'dv'] as $locale) {
        $initiative->addMedia(fundraisingPdf('Proposal '.$locale))->toMediaCollection('proposal_'.$locale);
    }
}

function fundraisingEvent(array $overrides = []): Event
{
    $body = ['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Workshop details']]]];

    return Event::create([
        'slug' => 'workshop', 'title' => 'Youth workshop', 'title_dv' => 'ވޯކްޝޮޕް',
        'excerpt' => 'Workshop details', 'excerpt_dv' => 'ތަފްސީލު', 'content' => $body, 'content_dv' => $body,
        'location' => 'Male', 'location_dv' => 'މާލެ', 'starts_at' => now()->addDays(2),
        ...$overrides,
    ]);
}

test('editors can upload campaign proposals and only complete approved revisions become available', function () {
    $asset = fundraisingAsset($this->editor);
    $extra = fundraisingAsset($this->editor, 'Workshop');
    $this->get('/admin/fundraising-campaigns')->assertRedirect('/admin/login');
    $this->actingAs($this->editor);
    $input = FundraisingCampaign::factory()->make(['slug' => 'youth', 'cover_media_asset_id' => $asset->id]);
    $data = [
        ...$input->getAttributes(),
        'title_dv' => $input->title_dv,
        'description' => $input->description,
        'description_dv' => $input->description_dv,
        'starts_at' => now('Indian/Maldives')->subDay()->toDateTimeString(),
        'ends_at' => now('Indian/Maldives')->addWeek()->toDateTimeString(),
        'image_ids' => [['image' => $extra->id]],
        'proposal_en' => [fundraisingPdf('Approved English')],
    ];

    Livewire::test(CreateFundraisingCampaign::class)
        ->fillForm([...$data, 'proposal_en' => [UploadedFile::fake()->image('invalid.png')]])
        ->call('create')->assertHasFormErrors(['proposal_en'])
        ->fillForm($data)->call('create')->assertHasNoFormErrors();

    $campaign = FundraisingCampaign::sole();
    expect($campaign->ends_at->toDateTimeString())->toBe(now()->addWeek()->toDateTimeString());
    expect(fn () => $campaign->publish($this->editor))->toThrow(AuthorizationException::class);
    expect(fn () => $campaign->publish($this->publisher))->toThrow(ValidationException::class);
    Livewire::test(EditFundraisingCampaign::class, ['record' => $campaign->id])->assertActionHidden('publish')
        ->fillForm(['proposal_dv' => [fundraisingPdf('Approved Dhivehi')]])->call('save')->assertHasNoFormErrors();

    $preview = "/content-preview/fundraising_campaigns/{$campaign->id}/dv";
    $this->get($preview)->assertOk()->assertInertia(fn (Assert $page) => $page->where('preview', true)
        ->where('initiative.proposal_url', $preview.'/proposal'));
    $this->get($preview.'/proposal')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    auth()->forgetGuards();

    $this->get('/en/Fundraising/youth')->assertNotFound();
    $this->get('/en/Fundraising/youth/proposal')->assertNotFound();
    $this->get($preview.'/proposal')->assertRedirect();
    $this->get(MediaAsset::deliveryUrl($extra->uuid))->assertNotFound();

    $campaign->publish($this->publisher);
    $this->get('/dv/Fundraising')->assertInertia(fn (Assert $page) => $page->has('campaigns', 1)
        ->where('campaigns.0.url', '/dv/Fundraising/youth'));
    $this->get('/dv/Fundraising/youth')->assertInertia(fn (Assert $page) => $page
        ->where('alternateUrl', '/en/Fundraising/youth')->where('initiative.images.0.url', MediaAsset::deliveryUrl($extra->uuid)));
    $this->get('/dv/Fundraising/youth/proposal')->assertDownload('youth-dv.pdf')
        ->assertStreamedContent("%PDF-1.4\nApproved Dhivehi");

    $this->actingAs($this->editor);
    Livewire::test(EditFundraisingCampaign::class, ['record' => $campaign->id])
        ->fillForm(['proposal_en' => [fundraisingPdf('Revised English')]])->call('save')->assertHasNoFormErrors();
    expect($campaign->refresh()->has_pending_changes)->toBeTrue();
    auth()->forgetGuards();
    $this->get('/en/Fundraising/youth/proposal')->assertStreamedContent("%PDF-1.4\nApproved English");
    $campaign->publish($this->publisher);
    $this->get('/en/Fundraising/youth/proposal')->assertStreamedContent("%PDF-1.4\nRevised English");
    $campaign->unpublish($this->publisher);
    $this->get('/en/Fundraising/youth/proposal')->assertNotFound();
    $this->get(MediaAsset::deliveryUrl($extra->uuid))->assertNotFound();
    expect(fn () => $extra->delete())->toThrow(ValidationException::class);
    expect($campaign->delete())->toBeTrue()->and($extra->delete())->toBeTrue();
});

test('campaign status respects dates, approved changes and staff closure independently of progress', function () {
    $campaign = FundraisingCampaign::factory()->create([
        'slug' => 'campaign', 'title' => 'Campaign', 'cover_media_asset_id' => fundraisingAsset($this->editor)->id,
        'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2),
    ]);
    addFundraisingProposals($campaign);
    $campaign->publish($this->publisher);
    $url = '/en/Fundraising/campaign';
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('initiative.status', 'scheduled')->where('initiative.inquiry_url', null));
    $this->post($url.'/inquiries', $this->visitor)->assertNotFound();
    $this->travel(1)->hour();
    $campaign->setOpen($this->editor, false);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('initiative.status', 'closed'));
    $this->get($url.'/proposal')->assertOk();
    $this->post($url.'/inquiries', $this->visitor)->assertNotFound();
    $campaign->setOpen($this->editor, true);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('initiative.status', 'open'));

    $this->actingAs($this->editor);
    Livewire::test(EditFundraisingCampaign::class, ['record' => $campaign->id])
        ->callAction('verifiedAmount', data: ['amount' => '1500.75'])->assertHasNoActionErrors();
    $campaign->updateVerifiedAmount($this->publisher, '1500.75');
    expect(fn () => $campaign->updateVerifiedAmount($this->editor, '-1.00'))->toThrow(ValidationException::class);
    expect(fn () => $campaign->updateVerifiedAmount(User::factory()->create(), '1'))->toThrow(AuthorizationException::class);
    $campaign->update(['target_amount' => '4000']);
    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('initiative.target_amount', '1000.00')->where('initiative.current_amount_raised', '1500.75')
        ->where('initiative.percentage', fn ($number): bool => abs($number - 150.075) < 0.0001)
        ->where('initiative.target_reached', true));
    $log = FundraisingProgressLog::sole();
    expect($log->fundraisable->is($campaign))->toBeTrue()
        ->and($log->previous_amount)->toBe('0.00')->and($log->new_amount)->toBe('1500.75')
        ->and($log->actor->is($this->editor))->toBeTrue()->and($log->created_at->equalTo(now()))->toBeTrue();
    auth()->forgetGuards();

    $this->travel(1)->hour();
    $this->post($url.'/inquiries', $this->visitor)->assertNotFound();
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('initiative.status', 'closed'));
    $campaign->setOpen($this->editor, false);
    $campaign->update(['ends_at' => now()->addDay()]);
    expect(fn () => $campaign->setOpen($this->editor, true))->toThrow(ValidationException::class);
    $campaign->publish($this->publisher);
    $campaign->setOpen($this->editor, true);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('initiative.status', 'open')->where('initiative.target_amount', '4000.00'));
});

test('campaign inquiries and feedback use the approved initiative, distinct inboxes and refresh-safe confirmation', function () {
    $campaign = FundraisingCampaign::factory()->create([
        'slug' => 'campaign', 'title' => 'Campaign', 'title_dv' => 'ކެމްޕޭން',
        'cover_media_asset_id' => fundraisingAsset($this->editor)->id, 'feedback_enabled' => true,
    ]);
    addFundraisingProposals($campaign);
    $campaign->publish($this->publisher);

    $settings = app(FeedbackSettings::class);
    $settings->feedback_inbox_email = 'feedback@example.org';
    $settings->save();
    $general = app(GeneralSettings::class);
    $general->feedback_enabled_sections = [...$general->feedback_enabled_sections, 'fundraising' => true];
    $general->save();

    $url = '/dv/Fundraising/campaign';
    $this->post($url.'/inquiries', [...$this->visitor, 'event_id' => 456, 'fundraising_campaign_id' => 123])
        ->assertStatus(303)->assertRedirect($url);
    $inquiry = DonationInquiry::sole();
    expect($inquiry->type)->toBe('campaign')->and($inquiry->event_id)->toBeNull()
        ->and($inquiry->campaign->is($campaign))->toBeTrue()->and($inquiry->locale)->toBe('dv')
        ->and($inquiry->initiative_title)->toBe('ކެމްޕޭން');
    Mail::assertSent(VisitorMessage::class, fn (VisitorMessage $message): bool => $message->hasTo('donations@example.org') && $message->submission->is($inquiry));
    (new VisitorMessage($inquiry))->assertSeeInHtml('ކެމްޕޭން')->assertSeeInHtml($this->visitor['message']);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('inquiryReceived', 'ދެ ދުވަސް')
        ->where('feedbackUrl', '/dv/feedback/fundraising/campaign'))->assertDontSee($this->visitor['email']);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('inquiryReceived', null));
    expect(DonationInquiry::count())->toBe(1)->and($campaign->refresh()->current_amount_raised)->toBe('0.00');

    $this->get('/dv/Fundraising')->assertInertia(fn (Assert $page) => $page->where('feedbackUrl', '/dv/feedback/fundraising'));
    $this->post('/dv/feedback/fundraising/campaign', $this->visitor)->assertRedirect($url);
    $feedback = FeedbackSubmission::sole();
    expect($feedback->feedbackable->is($campaign))->toBeTrue();
    Mail::assertSent(VisitorMessage::class, fn (VisitorMessage $mail): bool => $mail->hasTo('feedback@example.org') && $mail->submission->is($feedback));
    $campaign->update(['feedback_enabled' => false]);
    $campaign->publish($this->publisher);
    $this->post('/dv/feedback/fundraising/campaign', $this->visitor)->assertNotFound();
    expect(FeedbackSubmission::count())->toBe(1);
});

test('programme opportunities respect approved programme dates and retain inquiries after removal', function () {
    $event = fundraisingEvent();
    $asset = fundraisingAsset($this->editor);
    $opportunity = EventDonationOpportunity::factory()->for($event)->create([
        'slug' => 'support', 'title' => 'Workshop support', 'title_dv' => 'ވޯކްޝޮޕް އެހީ',
        'cover_media_asset_id' => $asset->id,
    ]);
    addFundraisingProposals($opportunity);
    expect(fn () => $opportunity->publish($this->publisher))->toThrow(ValidationException::class);
    $event->publish($this->publisher);
    $opportunity->publish($this->publisher);
    $opportunity->updateVerifiedAmount($this->publisher, '1001.51');
    $url = '/dv/Programes/workshop/donation-opportunities/support';
    $this->get('/dv/Programes/workshop')->assertInertia(fn (Assert $page) => $page
        ->where('donationOpportunities.0.inquiry_url', $url.'/inquiries')
        ->where('donationOpportunities.0.current_amount_raised', '1001.51')->where('donationOpportunities.0.target_reached', true));
    $this->get($url.'/proposal')->assertStreamedContent("%PDF-1.4\nProposal dv");
    $this->get('/dv/Programes/wrong/donation-opportunities/support/proposal')->assertNotFound();
    $this->post($url.'/inquiries', $this->visitor)->assertStatus(303)->assertRedirect($url);
    $inquiry = DonationInquiry::sole();
    expect($inquiry->opportunity->is($opportunity))->toBeTrue()->and($inquiry->event->is($event))->toBeTrue()
        ->and($inquiry->type)->toBe('event_opportunity')->and($inquiry->event_title)->toBe('ވޯކްޝޮޕް');
    (new VisitorMessage($inquiry))->assertSeeInHtml('ވޯކްޝޮޕް އެހީ')->assertSeeInHtml('ވޯކްޝޮޕް');
    $event->update(['starts_at' => now()->subHour()]);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('initiative.status', 'open'));

    $this->travel(3)->days();
    $this->post($url.'/inquiries', $this->visitor)->assertNotFound();
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('initiative.status', 'closed'));
    $this->get($url.'/proposal')->assertOk();
    expect(fn () => $opportunity->publish($this->publisher))->toThrow(ValidationException::class);

    $event->unpublish($this->publisher);
    $this->get($url)->assertNotFound();
    $this->get($url.'/proposal')->assertNotFound();
    $this->get(MediaAsset::deliveryUrl($asset->uuid))->assertNotFound();
    $event->delete();
    $opportunity->unpublish($this->publisher);
    $opportunity->delete();
    expect($inquiry->fresh()->event->trashed())->toBeTrue()->and($inquiry->fresh()->opportunity->trashed())->toBeTrue();
    $this->actingAs($this->editor);
    Livewire::test(ManageDonationInquiries::class)->filterTable('type', 'event_opportunity')
        ->assertCanSeeTableRecords([$inquiry])->mountTableAction('view', $inquiry)
        ->assertTableActionDataSet(['initiative_title' => 'ވޯކްޝޮޕް އެހީ', 'event_title' => 'ވޯކްޝޮޕް']);
});

test('staff can start an opportunity from its programme and the slug is scoped to that programme', function () {
    $first = fundraisingEvent();
    $second = fundraisingEvent(['slug' => 'second-workshop']);
    $this->actingAs($this->editor);
    Livewire::test(EditEvent::class, ['record' => $first->id])->assertActionExists('donationOpportunity');
    $data = ['title' => 'Opportunity', 'slug' => 'support', 'currency' => 'MVR', 'target_amount' => '25.00'];
    Livewire::withQueryParams(['event' => $first->id])->test(CreateEventDonationOpportunity::class)
        ->assertFormSet(['event_id' => $first->id])->fillForm($data)->call('create')->assertHasNoFormErrors();
    Livewire::test(CreateEventDonationOpportunity::class)->fillForm([...$data, 'event_id' => $first->id])
        ->call('create')->assertHasFormErrors(['slug']);
    Livewire::test(CreateEventDonationOpportunity::class)->fillForm([...$data, 'event_id' => $second->id])
        ->call('create')->assertHasNoFormErrors();
    expect(EventDonationOpportunity::count())->toBe(2);
});

test('a programme opportunity can reopen after an approved deadline extension and failed mail does not lose the inquiry', function () {
    $event = fundraisingEvent(['starts_at' => now()->addWeek()]);
    $event->publish($this->publisher);
    $opportunity = EventDonationOpportunity::factory()->for($event)->create([
        'slug' => 'sponsorship', 'inquiry_deadline_at' => now()->addHour(),
    ]);
    addFundraisingProposals($opportunity);
    $opportunity->publish($this->publisher);
    $url = '/en/Programes/workshop/donation-opportunities/sponsorship';

    $opportunity->setOpen($this->editor, false);
    $this->post($url.'/inquiries', $this->visitor)->assertNotFound();
    $opportunity->setOpen($this->editor, true);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('initiative.status', 'open'));

    $this->travel(1)->hour();
    $this->post($url.'/inquiries', $this->visitor)->assertNotFound();
    $opportunity->setOpen($this->editor, false);
    $opportunity->update(['inquiry_deadline_at' => now()->addDay()]);
    expect(fn () => $opportunity->setOpen($this->editor, true))->toThrow(ValidationException::class);
    $opportunity->publish($this->publisher);
    $opportunity->setOpen($this->editor, true);

    Mail::shouldReceive('to')->once()->with('donations@example.org')->andReturnSelf();
    Mail::shouldReceive('send')->once()->andReturnUsing(function (VisitorMessage $mail): void {
        expect(DonationInquiry::sole()->is($mail->submission))->toBeTrue();
        throw new RuntimeException('Mail service unavailable');
    });
    $this->post($url.'/inquiries', $this->visitor)->assertRedirect($url);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('inquiryReceived', 'Within two days'))
        ->assertDontSee('Mail service unavailable');
    $inquiry = DonationInquiry::sole();
    expect($inquiry->email_error)->toContain('Mail service unavailable')->and($inquiry->email_sent_at)->toBeNull()
        ->and($opportunity->refresh()->current_amount_raised)->toBe('0.00');
    expect(FundraisingProgressLog::count())->toBe(0);
});
