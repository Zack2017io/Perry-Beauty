<?php

namespace Modules\Groups\Notifications;

use Modules\Core\Notifications\StoreMessage;

class GroupMail extends StoreMessage
{
    /** @param  string  $text  A key in config/messages.php. */
    public function __construct(string $text, string $group)
    {
        parent::__construct('group_subject', $text, 'Open your account', route('shop.account.group'), ['group' => $group]);
    }
}
