<?php

namespace Modules\Ambassadors\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Core\Services\Messages;
use Modules\Core\Services\StoreSettings;

class AmbassadorMail extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  string  $message  A key in config/messages.php. */
    public function __construct(private readonly string $message) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $messages = app(Messages::class);

        return (new MailMessage)
            ->subject($messages->text('ambassador_subject'))
            ->greeting("Hello {$notifiable->name}")
            ->line($messages->text($this->message))
            ->action('Open your ambassador page', route('shop.account.ambassador'))
            ->salutation(app(StoreSettings::class)->get('name'));
    }
}
