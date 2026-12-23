<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\Messages;
use Modules\Core\Services\Notify;

class MessageController
{
    public function __construct(private readonly Messages $messages) {}

    public function edit(): Response
    {
        return Inertia::render('admin/Messages', [
            'messages' => collect($this->messages->all())
                ->map(fn (string $text, string $key): array => ['key' => $key, 'label' => config("messages.{$key}.label"), 'text' => $text])->values(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = array_fill_keys(array_keys(config('messages')), ['nullable', 'string', 'max:2000']);
        $this->messages->update($request->validate([...$rules, ...array_fill_keys(['order_subject', 'gift_card_subject', 'ambassador_subject'], ['nullable', 'string', 'max:150'])]));
        Notify::success('Messages saved.');

        return to_route('admin.messages.edit');
    }
}
