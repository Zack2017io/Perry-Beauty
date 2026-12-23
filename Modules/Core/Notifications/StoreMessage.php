<?php

namespace Modules\Core\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Core\Services\Messages;
use Modules\Core\Services\StoreSettings;

/**
 * An email to a customer with a text from config/messages.php and one button.
 */
class StoreMessage extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Not private: the queue would lose private values of a class that extends this one.
     *
     * @param  string  $subject  A key in config/messages.php, like $text.
     * @param  array<string, string>  $values  What to put in place of each {name}.
     */
    public function __construct(
        protected readonly string $subject,
        protected readonly string $text,
        protected readonly string $button,
        protected readonly string $url,
        protected readonly array $values = [],
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $messages = app(Messages::class);

        return (new MailMessage)
            ->subject($messages->text($this->subject, $this->values))
            ->greeting("Hello {$notifiable->name}")
            ->line($messages->text($this->text, $this->values))
            ->action($this->button, $this->url)
            ->salutation(app(StoreSettings::class)->get('name'));
    }
}
