<?php

namespace Modules\Support\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\CustomerMedia;
use Modules\Core\Services\Notify;
use Modules\Support\Enums\TicketCategory;
use Modules\Support\Http\Requests\HelpRequest;
use Modules\Support\Http\Requests\TicketMessageRequest;
use Modules\Support\Models\Ticket;
use Modules\Support\Services\TicketPresenter;
use Modules\Support\Services\TicketService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The customer's side. Whoever holds a ticket's long random link may read and answer it.
 */
class HelpController
{
    public function __construct(private readonly TicketService $tickets) {}

    public function create(): Response
    {
        return Inertia::render('shop/Help', ['categories' => TicketCategory::options()]);
    }

    public function store(HelpRequest $request): RedirectResponse
    {
        $ticket = $this->tickets->open($request->values(), $request->validated('message'), $request->file('media') ?? []);
        Notify::success('Thank you. We have received your message.');

        return to_route('shop.help.show', $ticket->token);
    }

    public function show(Ticket $ticket, TicketPresenter $presenter): Response
    {
        return Inertia::render('shop/Ticket', [
            'token' => $ticket->token,
            'ticket' => $presenter->conversation($ticket, "/help/{$ticket->token}/files"),
        ]);
    }

    public function reply(TicketMessageRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->tickets->addCustomerMessage($ticket, $request->validated('message'));
        Notify::success('Your message was sent.');

        return to_route('shop.help.show', $ticket->token);
    }

    public function file(Ticket $ticket, int $file, CustomerMedia $files): BinaryFileResponse
    {
        return $files->response($ticket->files()->findOrFail($file)->path);
    }
}
