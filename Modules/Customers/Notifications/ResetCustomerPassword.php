<?php

namespace Modules\Customers\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;

class ResetCustomerPassword extends ResetPassword
{
    protected function resetUrl($notifiable): string
    {
        return route('shop.account.password.reset', ['token' => $this->token, 'email' => $notifiable->email]);
    }
}
