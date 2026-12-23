<?php

use App\Providers\AppServiceProvider;
use Modules\Core\Providers\AuthServiceProvider;
use Modules\Core\Providers\CoreServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    AuthServiceProvider::class,
];
