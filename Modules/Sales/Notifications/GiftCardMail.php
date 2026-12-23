<?php

namespace Modules\Sales\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;
use Modules\Core\Services\Messages;
use Modules\Core\Services\StoreSettings;
use Modules\Sales\Models\GiftCard;

/**
 * The only place a gift card's code is shown.
 */
class GiftCardMail extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param  Collection<int, GiftCard>  $cards */
    public function __construct(private readonly Collection $cards) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $messages = app(Messages::class);

        return (new MailMessage)
            ->subject($messages->text('gift_card_subject'))
            ->greeting('Gift card')
            ->line($messages->text('gift_card_email'))
            ->lines($this->cards->map($this->describe(...)))
            ->action('Go to the shop', url('/'))
            ->salutation(app(StoreSettings::class)->get('name'));
    }

    private function describe(GiftCard $card): string
    {
        $expiry = $card->expires_on ? ", use it by {$card->expires_on->format('F j, Y')}" : '';

        return "**{$card->code}** ({$card->currency} {$card->balance}{$expiry})";
    }
}
