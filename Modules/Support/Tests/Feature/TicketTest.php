<?php

namespace Modules\Support\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Models\Setting;
use Modules\Core\Tests\CreatesUsers;
use Modules\Support\Enums\SupportPermission;
use Modules\Support\Enums\TicketStatus;
use Modules\Support\Models\Ticket;
use Modules\Support\Notifications\TicketMail;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Storage::fake('local');
    }

    private function open(array $changes = []): Ticket
    {
        $this->post('/help', ['name' => 'Ada', 'email' => 'ada@example.com', 'category' => 'delivery', 'message' => 'Where is it?', ...$changes])
            ->assertSessionHasNoErrors();

        return Ticket::query()->latest('id')->first();
    }

    private function assertMailed(string $email, string $text): void
    {
        Notification::assertSentOnDemand(TicketMail::class, fn (TicketMail $mail, array $channels, AnonymousNotifiable $to): bool => $to->routes['mail'] === $email
            && str_contains(implode($mail->toMail($to)->introLines), $text));
    }

    public function test_a_help_request_becomes_a_ticket_and_both_sides_are_told(): void
    {
        Setting::query()->create(['key' => 'support_email', 'value' => 'help@example.com']);
        $ticket = $this->open(['satisfaction' => 2, 'media' => [UploadedFile::fake()->image('box.jpg')]]);

        $this->assertMailed('ada@example.com', 'We have received your message');
        $this->assertMailed('help@example.com', 'new help request');
        $this->get("/help/{$ticket->token}")->assertInertia(fn ($page) => $page->has('ticket.messages', 1)->has('ticket.files', 1)->missing('ticket.email'));
        $this->get("/help/{$ticket->id}")->assertNotFound();
        $this->post('/help', ['category' => 'nonsense', 'satisfaction' => 9])->assertSessionHasErrors(['name', 'email', 'category', 'message', 'satisfaction']);
    }

    public function test_files_open_only_with_their_own_ticket(): void
    {
        $ticket = $this->open(['media' => [UploadedFile::fake()->image('box.jpg')]]);
        $file = $ticket->files->sole()->id;

        $this->get("/help/{$ticket->token}/files/{$file}")->assertOk();
        $this->get('/help/'.$this->open()->token."/files/{$file}")->assertNotFound();
        $this->get("/admin/tickets/{$ticket->id}/files/{$file}")->assertRedirect('/admin/login');
    }

    public function test_an_answer_is_sent_and_a_new_message_opens_the_ticket_again(): void
    {
        $ticket = $this->open();
        $user = $this->userWith(...SupportPermission::cases());
        $this->actingAs($user);

        $this->get('/admin')->assertInertia(fn ($page) => $page->where('alerts.0.message', '1 help request to answer'));
        $this->post("/admin/tickets/{$ticket->id}/messages", ['message' => 'Tomorrow'])->assertSessionHasNoErrors();
        $this->assertSame([TicketStatus::InProgress, $user->id], [$ticket->fresh()->status, $ticket->fresh()->assigned_to]);
        $this->assertMailed('ada@example.com', 'We have answered');
        $this->get("/admin/tickets/{$ticket->id}")->assertInertia(fn ($page) => $page->has('assignees', 1)->has('ticket.answeredBy', 1));

        // The customer sees the answer, but not the name of who wrote it.
        $this->get("/help/{$ticket->token}")->assertInertia(fn ($page) => $page->where('ticket.messages.1.isFromStore', true)->missing('ticket.answeredBy'));

        $this->put("/admin/tickets/{$ticket->id}", ['status' => 'resolved', 'assigned_to' => ''])->assertSessionHasNoErrors();
        $this->assertSame([TicketStatus::Resolved, null], [$ticket->fresh()->status, $ticket->fresh()->assigned_to]);
        $this->post("/help/{$ticket->token}", ['message' => 'Still nothing'])->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
    }

    public function test_tickets_can_be_found_and_exported_safely(): void
    {
        $this->open(['message' => '=HYPERLINK("https://evil.example")']);
        $this->open(['email' => 'eve@example.com']);
        $this->actingAs($this->userWith(SupportPermission::ViewTickets));

        $this->get('/admin/tickets?search=EVE')->assertInertia(fn ($page) => $page->has('tickets.data', 1));
        $this->get('/admin/tickets?mine=1')->assertInertia(fn ($page) => $page->has('tickets.data', 0));
        $csv = $this->get('/admin/tickets/export')->assertOk()->streamedContent();
        $this->assertCount(3, array_filter(explode("\n", $csv)));
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_viewing_does_not_allow_answering(): void
    {
        $ticket = $this->open();

        $this->actingAs($this->userWith(SupportPermission::ViewTickets))->get("/admin/tickets/{$ticket->id}")->assertOk();
        $this->post("/admin/tickets/{$ticket->id}/messages", ['message' => 'Hi'])->assertForbidden();
        $this->put("/admin/tickets/{$ticket->id}", ['status' => 'resolved'])->assertForbidden();
        $this->actingAs($this->userWith())->get('/admin/tickets/export')->assertForbidden();
    }
}
