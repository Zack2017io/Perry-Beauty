<?php

namespace Modules\Support\Alerts;

use App\Models\User;
use Illuminate\Support\Str;
use Modules\Core\Contracts\AdminAlert;
use Modules\Support\Enums\SupportPermission;
use Modules\Support\Enums\TicketStatus;
use Modules\Support\Models\Ticket;

class OpenTicketsAlert implements AdminAlert
{
    public function for(User $user): ?array
    {
        if (! $user->can(SupportPermission::ViewTickets) || ! $count = Ticket::query()->where('status', TicketStatus::Open)->count()) {
            return null;
        }

        return [
            'message' => $count.' help '.Str::plural('request', $count).' to answer',
            'href' => route('admin.tickets.index', ['status' => TicketStatus::Open->value], false),
        ];
    }
}
