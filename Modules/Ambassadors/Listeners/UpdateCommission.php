<?php

namespace Modules\Ambassadors\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Ambassadors\Services\Commissions;
use Modules\Sales\Events\OrderChanged;

class UpdateCommission implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(private readonly Commissions $commissions) {}

    public function handle(OrderChanged $event): void
    {
        $this->commissions->syncOrder($event->order);
    }
}
