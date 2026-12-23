<?php

namespace Modules\Sales\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;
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
        $summary = match ($this->order->status) {
            OrderStatus::Placed => 'Thank you. We have received your order.',
            OrderStatus::Shipped => 'Your order is on its way.',
            OrderStatus::Delivered => 'Your order was delivered. Tell us what you think: you can review each item from your order page.',
            OrderStatus::Cancelled => $this->order->payment_id
                ? 'Your order was cancelled. We have sent your money back, which can take up to 10 days to reach you.'
                : 'Your order was cancelled.',
        };

        return (new MailMessage)
            ->subject("{$store}: order {$this->order->id} {$this->order->status->value}")
            ->greeting("Order {$this->order->id}")
            ->line($summary)
            ->lines($this->order->items->map(fn (OrderItem $item): string => "{$item->quantity} × {$item->product_name}, {$item->variant_title}"))
            ->when($this->order->discount_name, fn (MailMessage $mail, string $name) => $mail->line("Discount: {$name}"))
            ->when((float) $this->order->tax_total > 0, fn (MailMessage $mail) => $mail->line("Tax: {$this->order->currency} {$this->order->tax_total}"))
            ->line("Total: {$this->order->currency} {$this->order->total}")
            ->when($this->order->tracking_number, fn (MailMessage $mail, string $number) => $mail->line("Tracking number: {$number}"))
            ->action('View your order', route('shop.order', $this->order->token))
            ->salutation($store);
    }
}
