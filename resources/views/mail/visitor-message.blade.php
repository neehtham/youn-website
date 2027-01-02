<p>{{ $submission->name }} &lt;{{ $submission->email }}&gt;</p>
<p>{{ $submission->created_at->toIso8601String() }} · {{ $submission->locale }}</p>
@if ($submission instanceof \App\Models\FeedbackSubmission)
    <p>{{ $submission->section_key }} · {{ $submission->source_url }}</p>
@elseif ($submission instanceof \App\Models\DonationInquiry && $submission->initiative_title)
    <p>{{ $submission->initiative_title }}</p>
    @if ($submission->event_title)
        <p>{{ $submission->event_title }}</p>
    @endif
@endif
<p dir="auto" style="white-space: pre-wrap">{{ $submission->message }}</p>
