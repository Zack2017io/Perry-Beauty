<?php

namespace Modules\Customers\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Modules\Customers\Support\Address;

#[Fillable(Address::FIELDS)]
class CustomerAddress extends Model {}
