<?php

use Laravel\Fortify\Features;
use Modules\Core\Http\Middleware\EnsureUserIsActive;

/*
 * Fortify signs users in to the admin. Customers get their own guard.
 */
return [
    'guard' => 'web',
    'passwords' => 'users',
    'username' => 'email',
    'email' => 'email',
    'lowercase_usernames' => true,
    'home' => '/admin',
    'prefix' => 'admin',
    'domain' => null,
    'middleware' => ['web', 'auth.session', EnsureUserIsActive::class],
    'limiters' => [
        'login' => 'login',
        'two-factor' => 'two-factor',
    ],
    'redirects' => [
        'logout' => '/admin/login',
    ],
    'views' => true,
    'features' => [
        Features::resetPasswords(),
        Features::updatePasswords(),
        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]),
    ],
];
