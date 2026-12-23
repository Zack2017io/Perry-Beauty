<?php

namespace Modules\Ambassadors\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A photo, video or document that ambassadors may use to promote the store.
 */
#[Fillable(['name', 'path'])]
class AmbassadorAsset extends Model {}
