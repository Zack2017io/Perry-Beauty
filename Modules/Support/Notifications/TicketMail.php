<?php

namespace Modules\Support\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Core\Services\StoreSettings;

/**
 * Says something happened on a ticket and links to it. Never repeats what was written, because
 * email is not private.
 */
class TicketMail extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $ticketNumber,
        private readonly string $text,
        private readonly string $url,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $store = app(StoreSettings::class)->get('name');

        return (new MailMessage)
            ->subject("{$store}: help request {$this->ticketNumber}")
            ->greeting("Help request {$this->ticketNumber}")
            ->line($this->text)
            ->action('Open the conversation', $this->url)
            ->salutation($store);
    }
}
