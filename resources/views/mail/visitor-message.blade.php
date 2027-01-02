<p>{{ $submission->name }} &lt;{{ $submission->email }}&gt;</p>
<p>{{ $submission->created_at->toIso8601String() }} · {{ $submission->locale }}</p>
@if ($submission instanceof \App\Models\FeedbackSubmission)
    <p>{{ $submission->section_key }} · {{ $submission->source_url }}</p>
@endif
<p dir="auto" style="white-space: pre-wrap">{{ $submission->message }}</p>
