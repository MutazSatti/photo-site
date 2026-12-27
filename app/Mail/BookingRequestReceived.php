<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BookingRequestReceived extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'طلب تصوير جديد من الموقع');
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.booking-request',
            with: ['dashboardUrl' => route('admin.messages')],
        );
    }
}
