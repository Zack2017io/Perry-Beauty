<?php

namespace Modules\Sales\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;
use Modules\Core\Services\Messages;
use Modules\Core\Services\StoreSettings;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Models\Order;
use Modules\Sales\Models\OrderItem;

/**
 * Tells a customer their order was placed, shipped, delivered or cancelled.
 */
class OrderUpdate extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(private readonly Order $order) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $store = app(StoreSettings::class)->get('name');
        $messages = app(Messages::class);
        $summary = match (true) {
            $this->order->status === OrderStatus::Cancelled && $this->order->isPaid() => 'order_refunded_email',
            $this->order->status === OrderStatus::Delivered && $this->order->hasOnlyGiftCards() => 'order_gift_cards',
            default => "order_{$this->order->status->value}_email",
        };
        $values = ['order' => $this->order->id];

        return (new MailMessage)
            ->subject($messages->text('order_subject', $values))
            ->greeting("Order {$this->order->id}")
            ->line($messages->text($summary, $values))
            ->lines($this->order->items->map(fn (OrderItem $item): string => "{$item->quantity} × {$item->product_name}, {$item->variant_title}"))
            ->when($this->order->discount_name, fn (MailMessage $mail, string $name) => $mail->line("Discount: {$name}"))
            ->when((float) $this->order->tax_total > 0, fn (MailMessage $mail) => $mail->line("Tax: {$this->order->currency} {$this->order->tax_total}"))
            ->line("Total: {$this->order->currency} {$this->order->total}")
            ->when((float) $this->order->gift_card_total > 0, fn (MailMessage $mail) => $mail->line("Paid with your gift card: {$this->order->currency} {$this->order->gift_card_total}"))
            ->when($this->order->tracking_number, fn (MailMessage $mail, string $number) => $mail->line("Tracking number: {$number}"))
            ->action('View your order', route('shop.order', $this->order->token))
            ->salutation($store);
    }
}
