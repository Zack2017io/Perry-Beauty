<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * How many of a variant are at a location. Change it only through StockService, which records why.
 */
#[Fillable(['product_variant_id', 'stock_location_id', 'on_hand'])]
class StockLevel extends Model {}
