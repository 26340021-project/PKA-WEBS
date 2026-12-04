<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Application $application)
    {
        $this->application->loadMissing(['user', 'careerListing']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Lamaran baru: '.$this->application->careerListing->title,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.application-submitted');
    }
}
