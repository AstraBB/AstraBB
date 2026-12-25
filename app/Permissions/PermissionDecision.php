<?php

namespace App\Permissions;

class PermissionDecision
{
    public function __construct(
        public readonly string $key,
        public readonly bool $allowed,
        public readonly string $reason,
        public readonly ?string $sourceGroup = null,
        public readonly ?string $sourceLevel = null,
        public readonly bool $moduleDisabled = false,
        public readonly ?string $missingDependency = null,
    ) {}
}
