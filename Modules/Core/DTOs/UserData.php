<?php

namespace Modules\Core\DTOs;

final readonly class UserData
{
    /** @param  list<int>  $roleIds */
    public function __construct(
        public string $name,
        public string $email,
        public bool $isActive,
        public array $roleIds,
    ) {}
}
