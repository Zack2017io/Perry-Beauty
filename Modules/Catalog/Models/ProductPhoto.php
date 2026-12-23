<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A photo, optionally of one option value, so the gallery can follow the chosen shade.
 */
#[Fillable(['product_option_value_id', 'path', 'alt', 'position'])]
class ProductPhoto extends Model {}
