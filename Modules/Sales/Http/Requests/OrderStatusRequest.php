<?php

namespace Modules\Sales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Sales\Enums\OrderStatus;

class OrderStatusRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'tracking_url' => ['nullable', 'url:https', 'max:255'],
        ];
    }

    public function status(): OrderStatus
    {
        return $this->enum('status', OrderStatus::class);
    }

    /** @return array<string, ?string> */
    public function tracking(): array
    {
        return $this->status() === OrderStatus::Shipped ? $this->safe(['tracking_number', 'tracking_url']) : [];
    }
}
