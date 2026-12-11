<?php

namespace App\Services\Admin;

use App\Models\AdminConfigChangeLog;

class AdminAudit
{
    public static function record(string $area, string $action, ?string $type = null, ?int $id = null, array $changes = []): void
    {
        AdminConfigChangeLog::record($area, $action, $changes, $type, $id);
    }
}
