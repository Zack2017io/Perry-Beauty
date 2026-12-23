<?php

namespace Modules\Storefront\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Core\Services\StoreSettings;
use Modules\Storefront\Enums\MenuPlace;
use Modules\Storefront\Models\MenuLink;
use Modules\Storefront\Services\ShopCurrency;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every shop page its announcement, menus and footer details.
 */
class ShareShopLayout
{
    public function __construct(
        private readonly ShopCurrency $currency,
        private readonly StoreSettings $settings,
    ) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        Inertia::share('shop', fn (): array => [
            'tagline' => $this->settings->get('tagline'),
            'announcement' => $this->settings->get('announcement'),
            'supportEmail' => $this->settings->get('support_email'),
            'currency' => $this->currency->code(),
            'currencies' => $this->currency->choices(),
            'menus' => $this->menus(),
        ]);

        return $next($request);
    }

    /** @return array<string, list<array{label: string, url: string}>> */
    private function menus(): array
    {
        $links = MenuLink::query()->orderBy('position')->get();

        return collect(MenuPlace::cases())->mapWithKeys(fn (MenuPlace $place): array => [
            $place->value => $links->where('place', $place)->map->only(['label', 'url'])->values()->all(),
        ])->all();
    }
}
