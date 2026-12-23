<?php

namespace Modules\Support\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Support\Enums\TicketCategory;
use Modules\Support\Enums\TicketStatus;

/**
 * A private conversation with a customer. Its id is the ticket number they see.
 */
#[Fillable(['token', 'assigned_to', 'name', 'email', 'order_number', 'satisfaction', 'category', 'status'])]
class Ticket extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['category' => TicketCategory::class, 'status' => TicketStatus::class];
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return HasMany<TicketMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->orderBy('id');
    }

    /** @return HasMany<TicketFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(TicketFile::class)->orderBy('id');
    }
}
