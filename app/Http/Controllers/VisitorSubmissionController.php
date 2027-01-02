<?php

namespace App\Http\Controllers;

use App\Http\Requests\VisitorSubmissionRequest;
use App\Models\DonationInquiry;
use App\Models\FeedbackSource;
use App\Models\VisitorSubmission;
use App\Settings\DonationSettings;
use App\Settings\FeedbackSettings;
use Illuminate\Http\RedirectResponse;

class VisitorSubmissionController extends Controller
{
    public function inquiry(VisitorSubmissionRequest $request, DonationSettings $settings): RedirectResponse
    {
        $this->receive($request, new DonationInquiry, $settings->donations_inbox_email);

        $locale = $request->route('locale');

        return redirect()->route($locale ? 'localized.donate' : 'donate', $locale ? ['locale' => $locale] : [], 303)
            ->with('inquiryReceived', $settings->inquiry_response_time_text[app()->getLocale()] ?? '');
    }

    public function feedback(VisitorSubmissionRequest $request, FeedbackSettings $settings): RedirectResponse
    {
        $feedback = FeedbackSource::submission($request->route('section'), $request->route('slug'));
        $this->receive($request, $feedback, $settings->feedback_inbox_email);

        return redirect($feedback->source_url, 303)->with('feedbackReceived', true);
    }

    private function receive(VisitorSubmissionRequest $request, VisitorSubmission $submission, ?string $inbox): void
    {
        $submission->fill($request->safe()->only(['name', 'email', 'message']));
        $submission->locale = app()->getLocale();
        $submission->save();
        $submission->notifyInbox($inbox);
    }
}
