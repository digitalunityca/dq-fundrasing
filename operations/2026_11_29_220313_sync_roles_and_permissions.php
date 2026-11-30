<?php

declare(strict_types=1);

use App\Actions\SyncRolesAndPermissions;
use DragonCode\LaravelDeployOperations\Operation;

return new class extends Operation
{
    public function __invoke(): void
    {
        SyncRolesAndPermissions::run();
    }

    // Idempotent, so it runs on every deploy and picks up permission changes.
    public function shouldOnce(): bool
    {
        return false;
    }
};
