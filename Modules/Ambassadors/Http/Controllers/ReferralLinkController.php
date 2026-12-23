<?php

namespace Modules\Ambassadors\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Modules\Ambassadors\Services\AmbassadorProgram;
use Modules\Ambassadors\Services\Commissions;
use Modules\Core\Services\Notify;

/**
 * Remembers which ambassador sent a shopper. Old links of ended ambassadors still open the shop.
 */
class ReferralLinkController
{
    public function __invoke(Request $request, string $code, AmbassadorProgram $program, Commissions $commissions): RedirectResponse
    {
        $ambassador = $program->isOn() ? $commissions->working()->with('discount')->where('code', Str::upper($code))->first() : null;

        if ($ambassador) {
            Cookie::queue(Commissions::COOKIE, $ambassador->code, $program->rules()['link_days'] * 24 * 60);

            if ($ambassador->discount?->is_active) {
                Notify::success("Use code {$ambassador->code} in your bag for a discount.");
            }
        }

        $page = $request->string('to')->toString();

        // Only pages of this shop, so the link cannot be used to send people elsewhere.
        return redirect(preg_match('#^/(?![/\\\\])[\w\-/]*$#', $page) ? $page : '/');
    }
}
