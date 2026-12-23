<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SecurityController
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $confirmed = $user->hasEnabledTwoFactorAuthentication();
        $started = $user->two_factor_secret !== null;

        return Inertia::render('admin/Security', [
            'twoFactor' => [
                'confirmed' => $confirmed,
                'qrCodeSvg' => $started && ! $confirmed ? $user->twoFactorQrCodeSvg() : null,
                'secretKey' => $started && ! $confirmed ? decrypt($user->two_factor_secret) : null,
                'recoveryCodes' => $confirmed ? $user->recoveryCodes() : [],
            ],
        ]);
    }
}
