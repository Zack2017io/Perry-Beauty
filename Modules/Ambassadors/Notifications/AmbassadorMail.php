<?php

namespace Modules\Ambassadors\Notifications;

use Modules\Core\Notifications\StoreMessage;

class AmbassadorMail extends StoreMessage
{
    /** @param  string  $text  A key in config/messages.php. */
    public function __construct(string $text)
    {
        parent::__construct('ambassador_subject', $text, 'Open your ambassador page', route('shop.account.ambassador'));
    }
}
