<?php

namespace Modules\Support\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Services\CustomerMedia;
use Modules\Core\Services\Messages;
use Modules\Core\Services\StoreSettings;
use Modules\Support\Enums\TicketStatus;
use Modules\Support\Models\Ticket;
use Modules\Support\Notifications\TicketMail;

class TicketService
{
    public function __construct(
        private readonly CustomerMedia $media,
        private readonly Messages $messages,
        private readonly StoreSettings $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $values
     * @param  list<UploadedFile>  $files
     */
    public function open(array $values, string $message, array $files): Ticket
    {
        $ticket = DB::transaction(function () use ($values, $message, $files): Ticket {
            $ticket = Ticket::query()->create([...$values, 'token' => Str::random(40), 'status' => TicketStatus::Open]);
            $ticket->messages()->create(['body' => $message]);
            $ticket->files()->createMany($this->media->store($files, "tickets/{$ticket->id}"));

            return $ticket;
        });

        $this->tellCustomer($ticket, $this->messages->text('ticket_received_email'));
        $this->tellStore($ticket, 'A customer sent a new help request.');

        return $ticket;
    }

    /** A customer who writes again still needs help, even on a resolved ticket. */
    public function addCustomerMessage(Ticket $ticket, string $message): void
    {
        DB::transaction(function () use ($ticket, $message): void {
            $ticket->messages()->create(['body' => $message]);
            $ticket->update(['status' => TicketStatus::Open]);
        });

        $this->tellStore($ticket, 'A customer answered on a help request.');
    }

    public function answer(Ticket $ticket, User $user, string $message): void
    {
        DB::transaction(function () use ($ticket, $user, $message): void {
            $ticket->messages()->create(['body' => $message, 'is_from_store' => true, 'user_id' => $user->id]);
            $ticket->update(['status' => TicketStatus::InProgress, 'assigned_to' => $ticket->assigned_to ?? $user->id]);
        });

        $this->tellCustomer($ticket, $this->messages->text('ticket_answered_email'));
    }

    public function update(Ticket $ticket, TicketStatus $status, ?int $assigneeId): void
    {
        DB::transaction(function () use ($ticket, $status, $assigneeId): void {
            $before = $ticket->only(['status', 'assigned_to']);
            $ticket->update(['status' => $status, 'assigned_to' => $assigneeId]);

            AuditEvent::record('ticket.updated', $ticket, ['before' => $before, 'after' => $ticket->only(['status', 'assigned_to'])]);
        });
    }

    private function tellCustomer(Ticket $ticket, string $text): void
    {
        Notification::route('mail', $ticket->email)->notify(new TicketMail($ticket->id, $text, route('shop.help.show', $ticket->token)));
    }

    private function tellStore(Ticket $ticket, string $text): void
    {
        if ($email = $this->settings->get('support_email')) {
            Notification::route('mail', $email)->notify(new TicketMail($ticket->id, $text, route('admin.tickets.show', $ticket)));
        }
    }
}
