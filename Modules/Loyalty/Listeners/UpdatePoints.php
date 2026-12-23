<?php

namespace Modules\Loyalty\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Loyalty\Services\Points;
use Modules\Sales\Events\OrderChanged;

class UpdatePoints implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(private readonly Points $points) {}

    public function handle(OrderChanged $event): void
    {
        $this->points->syncOrder($event->order);
    }
}
