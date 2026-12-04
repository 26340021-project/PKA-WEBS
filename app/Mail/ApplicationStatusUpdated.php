<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationStatusUpdated extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Application $application)
    {
        $this->application->loadMissing(['user', 'careerListing']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pembaruan lamaran kerja Anda');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.application-status-updated');
    }
}
