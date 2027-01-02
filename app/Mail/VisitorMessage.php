<?php

namespace App\Mail;

use App\Models\DonationInquiry;
use App\Models\FeedbackSubmission;
use App\Models\VisitorSubmission;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class VisitorMessage extends Mailable
{
    public function __construct(public VisitorSubmission $submission) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->submission->email)],
            subject: match (true) {
                $this->submission instanceof FeedbackSubmission => 'Website feedback · '.$this->submission->section_key,
                $this->submission instanceof DonationInquiry && $this->submission->type === 'campaign' => 'Fundraising campaign inquiry',
                $this->submission instanceof DonationInquiry && $this->submission->type === 'event_opportunity' => 'Event donation opportunity inquiry',
                default => 'General donation inquiry',
            },
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.visitor-message');
    }
}
