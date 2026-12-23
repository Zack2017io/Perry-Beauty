<?php

namespace Modules\Support\Services;

use Modules\Support\Models\Ticket;

/**
 * Writes tickets as CSV, a few at a time, so any number of them fits in memory.
 */
class TicketExport
{
    private const HEADINGS = ['Number', 'Opened', 'Status', 'Category', 'Name', 'Email', 'Order', 'Satisfaction', 'Assigned to', 'Message'];

    public function write(): void
    {
        $file = fopen('php://output', 'w');
        fputcsv($file, self::HEADINGS, escape: '');

        foreach (Ticket::query()->with('assignee', 'messages')->lazyById(200) as $ticket) {
            fputcsv($file, array_map($this->safeCell(...), $this->row($ticket)), escape: '');
        }

        fclose($file);
    }

    /** @return list<string> */
    private function row(Ticket $ticket): array
    {
        return array_map(strval(...), [
            $ticket->id,
            $ticket->created_at->toDateTimeString(),
            $ticket->status->value,
            $ticket->category->label(),
            $ticket->name,
            $ticket->email,
            $ticket->order_number,
            $ticket->satisfaction,
            $ticket->assignee?->name,
            $ticket->messages->first()?->body,
        ]);
    }

    /** Customers write these cells, and a spreadsheet would run one that looks like a formula. */
    private function safeCell(string $text): string
    {
        return preg_match('/^[=+\-@\t\r]/', $text) ? "'{$text}" : $text;
    }
}
