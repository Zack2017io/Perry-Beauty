<?php

namespace Modules\Core\Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Core\Models\AuditEvent;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['update'])]
    #[TestWith(['delete'])]
    public function test_the_database_rejects_changes_to_the_log(string $operation): void
    {
        $event = AuditEvent::record('test.event');

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('append-only');

        $operation === 'update' ? $event->update(['event' => 'changed']) : $event->delete();
    }
}
