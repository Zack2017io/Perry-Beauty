<?php

namespace Modules\Ambassadors\Listeners;

use Modules\Ambassadors\Services\Commissions;
use Modules\Sales\Events\OrderReserved;

/** Not queued, because it reads the shopper's cookie. */
class NoteReferral
{
    public function __construct(private readonly Commissions $commissions) {}

    public function handle(OrderReserved $event): void
    {
        $this->commissions->noteReferral($event->order);
    }
}
