<?php

namespace Modules\Core\Services;

class ModuleSwitches
{
    public function __construct(private readonly StoreSettings $settings) {}

    public function isEnabled(string $module): bool
    {
        return ! in_array($module, $this->settings->get('disabled_modules'), true);
    }

    /** Whether the module that owns this permission is switched on. */
    public function allows(string $permission): bool
    {
        return $this->isEnabled(strstr($permission, '::', true));
    }
}
