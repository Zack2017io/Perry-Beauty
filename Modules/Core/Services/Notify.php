<?php

namespace Modules\Core\Services;

use Inertia\Inertia;

/**
 * Shows a pop-up notification on the next page the user sees.
 */
class Notify
{
    public static function success(string $message): void
    {
        self::send('success', $message);
    }

    public static function error(string $message): void
    {
        self::send('error', $message);
    }

    public static function warning(string $message): void
    {
        self::send('warning', $message);
    }

    public static function info(string $message): void
    {
        self::send('info', $message);
    }

    private static function send(string $type, string $message): void
    {
        Inertia::flash('notification', ['type' => $type, 'message' => $message]);
    }
}
