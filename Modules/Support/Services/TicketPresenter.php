<?php

namespace Modules\Support\Services;

use Modules\Support\Models\Ticket;
use Modules\Support\Models\TicketFile;
use Modules\Support\Models\TicketMessage;

class TicketPresenter
{
    /**
     * What both sides see. Who answered for the store is added only for the admin.
     *
     * @return array<string, mixed>
     */
    public function conversation(Ticket $ticket, string $filesUrl): array
    {
        return [
            ...$ticket->only(['id', 'status', 'name']),
            'category' => $ticket->category->label(),
            'messages' => $ticket->messages->map(fn (TicketMessage $message): array => [
                ...$message->only(['id', 'body']),
                'isFromStore' => $message->is_from_store,
                'createdAt' => $message->created_at->toIso8601String(),
            ])->all(),
            'files' => $ticket->files->map(fn (TicketFile $file): array => [
                ...$file->only(['id', 'type']),
                'url' => "{$filesUrl}/{$file->id}",
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function forAdmin(Ticket $ticket): array
    {
        $ticket->load('messages.user:id,name');

        return [
            ...$this->conversation($ticket, "/admin/tickets/{$ticket->id}/files"),
            ...$ticket->only(['email', 'order_number', 'satisfaction', 'assigned_to']),
            'answeredBy' => (object) $ticket->messages->whereNotNull('user_id')->mapWithKeys(fn (TicketMessage $message): array => [$message->id => $message->user->name])->all(),
        ];
    }
}
