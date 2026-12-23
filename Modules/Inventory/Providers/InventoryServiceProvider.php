<?php

namespace Modules\Inventory\Providers;

use Illuminate\Validation\ValidationException;
use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Providers\ModuleServiceProvider;
use Modules\Core\Services\ModuleSwitches;
use Modules\Inventory\Alerts\LowStockAlert;
use Modules\Inventory\Repositories\StockRepository;

class InventoryServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag(LowStockAlert::class, 'admin.alerts');
    }

    public function boot(): void
    {
        $this->loadModule(__DIR__.'/..');
        $this->keepVariantsThatHaveStock();
    }

    /** Removing an option value deletes variants, which must not make real stock disappear. */
    private function keepVariantsThatHaveStock(): void
    {
        ProductVariant::deleting(function (ProductVariant $variant): void {
            if (! app(ModuleSwitches::class)->isEnabled('inventory')) {
                return;
            }

            $onHand = app(StockRepository::class)->onHand($variant);

            if ($onHand > 0) {
                throw ValidationException::withMessages([
                    'options' => "{$variant->title} ({$variant->sku}) still has {$onHand} in stock. Set its stock to zero before removing it.",
                ]);
            }
        });
    }
}
