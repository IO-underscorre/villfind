<?php

namespace App\Mail;

use App\Models\Message;
use App\Support\FrontendUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells a villain's owner that a client sent a message through the contact
 * form. Addressed to the owner's account, so it is written in their language.
 * Sent in the background, so the form does not wait for the mail server; the
 * queued job is encrypted because it holds the client's name and the owner's
 * address.
 */
class UserContacted extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Message $contact) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('New message from :name', ['name' => $this->contact->full_name]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.user_contacted',
            with: [
                'name' => $this->contact->full_name,
                'url' => FrontendUrl::to("dashboard/messages/{$this->contact->id}"),
            ],
        );
    }
}
