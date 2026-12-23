<?php

namespace Modules\Core\Services;

use Illuminate\Support\Facades\DB;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Models\Setting;

/**
 * The texts customers get, saved in the admin on top of the defaults in config/messages.php.
 */
class Messages
{
    private const KEY = 'messages';

    public function __construct(private readonly StoreSettings $settings) {}

    /** @param  array<string, string|int>  $values  What to put in place of each {name}. */
    public function text(string $key, array $values = []): string
    {
        $values['store'] = $this->settings->get('name');

        return strtr($this->all()[$key], array_combine(array_map(fn (string $name): string => "{{$name}}", array_keys($values)), $values));
    }

    /** @return array<string, string> */
    public function all(): array
    {
        $defaults = array_map(fn (array $message): string => $message['text'], config('messages'));

        return array_replace($defaults, array_intersect_key($this->saved(), $defaults));
    }

    /** @param  array<string, ?string>  $texts  An empty one goes back to the default. */
    public function update(array $texts): void
    {
        DB::transaction(function () use ($texts): void {
            $before = $this->all();
            $changed = array_filter($texts, fn (?string $text, string $key): bool => $text !== null && $text !== config("messages.{$key}.text"), ARRAY_FILTER_USE_BOTH);
            Setting::query()->updateOrCreate(['key' => self::KEY], ['value' => $changed]);

            if ($different = array_diff_assoc($this->all(), $before)) {
                AuditEvent::record('messages.updated', changes: ['before' => array_intersect_key($before, $different), 'after' => $different]);
            }
        });
    }

    /** @return array<string, string> */
    private function saved(): array
    {
        return Setting::query()->find(self::KEY)->value ?? [];
    }
}
