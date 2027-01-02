<?php

namespace App\Http\Controllers;

use App\Http\Requests\VisitorSubmissionRequest;
use App\Models\DonationInquiry;
use App\Models\Event;
use App\Models\EventDonationOpportunity;
use App\Models\FeedbackSource;
use App\Models\FundraisingCampaign;
use App\Models\FundraisingInitiative;
use App\Settings\DonationSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FundraisingController extends Controller
{
    public function index(): Response
    {
        $locale = app()->getLocale();

        return Inertia::render('web/Fundraising', [
            'alternateUrl' => route('localized.fundraising.index', $locale === 'en' ? 'dv' : 'en', absolute: false),
            'campaigns' => FundraisingCampaign::published($locale)->latest('published_at')->latest('id')->get()
                ->map(fn (FundraisingCampaign $campaign): array => $campaign->publicDetails($campaign->published_snapshot, $locale, summary: true)),
        ]);
    }

    public function show(Request $request): Response
    {
        $initiative = $this->published($request);

        return $this->detail($request, $initiative, $initiative->published_snapshot);
    }

    public function proposal(Request $request): StreamedResponse
    {
        $initiative = $this->published($request);

        return $this->download($initiative, $initiative->published_snapshot);
    }

    public function preview(Request $request): Response|StreamedResponse
    {
        abort_unless($request->user()?->canEditContent(), 403);
        $model = match ($request->route('type')) {
            'fundraising_campaigns' => FundraisingCampaign::class,
            'event_donation_opportunities' => EventDonationOpportunity::class,
            default => abort(404),
        };
        $initiative = $model::findOrFail($request->route('id'));
        $snapshot = $initiative->draftSnapshot();

        return $request->routeIs('fundraising.preview.proposal')
            ? $this->download($initiative, $snapshot)
            : $this->detail($request, $initiative, $snapshot, preview: true);
    }

    public function inquiry(VisitorSubmissionRequest $request, DonationSettings $settings): RedirectResponse
    {
        $locale = app()->getLocale();
        [$initiative, $inquiry] = DB::transaction(function () use ($request, $locale): array {
            $initiative = $this->published($request, lock: true);
            abort_unless($initiative->publicStatus() === 'open', 404);
            $inquiry = new DonationInquiry($request->safe()->only(['name', 'email', 'message']));
            $inquiry->locale = $locale;
            $inquiry->associateInitiative($initiative, $locale);
            $inquiry->save();

            return [$initiative, $inquiry];
        }, attempts: 3);
        $inquiry->notifyInbox($settings->donations_inbox_email);

        return redirect($initiative->publicUrl($locale), 303)
            ->with('inquiryReceived', $settings->inquiry_response_time_text[$locale] ?? '');
    }

    private function published(Request $request, bool $lock = false): FundraisingInitiative
    {
        $locale = app()->getLocale();
        $slug = $request->route('slug');
        $eventSlug = $request->route('eventSlug');
        if (! $eventSlug) {
            return FundraisingCampaign::published($locale)->where('slug', $slug)->when($lock, fn ($query) => $query->lockForUpdate())
                ->firstOrFail();
        }

        $eventQuery = Event::published($locale)->where('slug', $eventSlug);
        $event = (clone $eventQuery)->firstOrFail();
        $opportunity = $event->donationOpportunities()->published($locale)->where('slug', $slug)
            ->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();

        // Recheck under the same locks used by publication and manual closure.
        if ($lock) {
            $event = $eventQuery->lockForUpdate()->firstOrFail();
            abort_unless($opportunity->event_id === $event->id, 404);
        }

        return $opportunity->setRelation('event', $event);
    }

    private function detail(Request $request, FundraisingInitiative $initiative, array $snapshot, bool $preview = false): Response
    {
        $locale = app()->getLocale();
        $event = $initiative instanceof EventDonationOpportunity ? $initiative->event : null;
        $eventCopy = $event?->published_snapshot['locales'][$locale] ?? null;

        return Inertia::render('web/FundraisingInitiative', [
            'initiative' => $initiative->publicDetails($snapshot, $locale, $preview),
            'preview' => $preview,
            'feedbackUrl' => $preview ? null : FeedbackSource::formUrl($request, $initiative),
            'alternateUrl' => $preview || ($event && empty($event->published_snapshot['locales'][$locale === 'en' ? 'dv' : 'en']['title']))
                ? null : $initiative->publicUrl($locale === 'en' ? 'dv' : 'en'),
            'inquiryReceived' => $preview ? null : session('inquiryReceived'),
            'indexUrl' => $event
                ? ($eventCopy ? route('localized.event.show', [$locale, $event->slug], absolute: false) : null)
                : route('localized.fundraising.index', $locale, absolute: false),
            'eventTitle' => $eventCopy['title'] ?? null,
        ]);
    }

    private function download(FundraisingInitiative $initiative, array $snapshot): StreamedResponse
    {
        $locale = app()->getLocale();
        $proposal = $initiative->proposal($snapshot, $locale) ?? abort(404);
        $disk = Storage::disk('local');
        $path = $proposal->getPathRelativeToRoot();
        abort_unless($disk->exists($path), 404);

        return $disk->download($path, $initiative->slug.'-'.$locale.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
