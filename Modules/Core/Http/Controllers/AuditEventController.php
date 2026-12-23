<?php

namespace Modules\Core\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\AuditEvent;

class AuditEventController
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/AuditLog', [
            'events' => AuditEvent::query()->with('user:id,name')->latest('id')->simplePaginate(50)
                ->through(fn (AuditEvent $event): array => [
                    'id' => $event->id,
                    'event' => $event->event,
                    'user' => $event->user?->name,
                    'subject' => $event->subject_type ? class_basename($event->subject_type).' #'.$event->subject_id : null,
                    'changes' => $event->changes,
                    'ipAddress' => $event->ip_address,
                    'createdAt' => $event->created_at->toIso8601String(),
                ]),
        ]);
    }
}
