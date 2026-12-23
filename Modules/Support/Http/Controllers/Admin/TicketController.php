<?php

namespace Modules\Support\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\CustomerMedia;
use Modules\Core\Services\Notify;
use Modules\Core\Support\Like;
use Modules\Support\Enums\SupportPermission;
use Modules\Support\Enums\TicketStatus;
use Modules\Support\Http\Requests\TicketMessageRequest;
use Modules\Support\Http\Requests\TicketRequest;
use Modules\Support\Models\Ticket;
use Modules\Support\Services\TicketExport;
use Modules\Support\Services\TicketPresenter;
use Modules\Support\Services\TicketService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController
{
    public function __construct(private readonly TicketService $tickets) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->enum('status', TicketStatus::class);
        $mine = $request->boolean('mine');

        return Inertia::render('admin/tickets/Index', [
            'filters' => ['search' => $search, 'status' => $status, 'mine' => $mine],
            'tickets' => Ticket::query()->with('assignee:id,name')
                ->when($search !== '', fn ($query) => $query->whereAny(['id', 'email', 'name', 'order_number'], 'ilike', Like::contains($search)))
                ->when($status, fn ($query) => $query->where('status', $status))
                ->when($mine, fn ($query) => $query->where('assigned_to', $request->user()->id))
                ->latest('id')->paginate(50)->withQueryString()
                ->through(fn (Ticket $ticket): array => [
                    ...$ticket->only(['id', 'name', 'status']),
                    'category' => $ticket->category->label(),
                    'assignee' => $ticket->assignee?->name,
                    'createdAt' => $ticket->created_at->toIso8601String(),
                ]),
        ]);
    }

    public function show(Ticket $ticket, TicketPresenter $presenter): Response
    {
        return Inertia::render('admin/tickets/Show', [
            'ticket' => $presenter->forAdmin($ticket),
            'assignees' => $this->assignees()->map->only(['id', 'name'])->values(),
        ]);
    }

    public function update(TicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->tickets->update($ticket, $request->enum('status', TicketStatus::class), $request->assigneeId());
        Notify::success('The help request was updated.');

        return to_route('admin.tickets.show', $ticket);
    }

    public function answer(TicketMessageRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->tickets->answer($ticket, $request->user(), $request->validated('message'));
        Notify::success('Your answer was sent.');

        return to_route('admin.tickets.show', $ticket);
    }

    public function file(Ticket $ticket, int $file, CustomerMedia $files): BinaryFileResponse
    {
        return $files->response($ticket->files()->findOrFail($file)->path);
    }

    public function export(TicketExport $export): StreamedResponse
    {
        return response()->streamDownload($export->write(...), 'help-requests-'.now()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return Collection<int, User> */
    private function assignees(): Collection
    {
        return User::query()->where('is_active', true)->with('roles')->orderBy('name')->get()
            ->filter(fn (User $user): bool => $user->holdsPermissions([SupportPermission::ManageTickets->value]));
    }
}
