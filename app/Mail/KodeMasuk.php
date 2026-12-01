<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class KodeMasuk extends Mailable
{
    public function __construct(public string $kode, public string $nama)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kode masuk Portal Wali Murid');
    }

    public function content(): Content
    {
        return new Content(text: 'emails.kode-masuk');
    }
}