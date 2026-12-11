<?php

namespace App\Services\Admin;

use App\Enums\User\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class AdminPermissions
{
    private array $resolved = [];

    public function allows(User $user, string $permission): bool
    {
        if ($user->isRoot()) {
            return true;
        }

        return in_array($permission, $this->forRole($user->role), true);
    }

    public function forRole(UserRole $role): array
    {
        return $this->resolved[$role->value] ??= $this->load($role);
    }

    private function load(UserRole $role): array
    {
        $defaults = match ($role) {
            UserRole::ROOT, UserRole::ADMIN => array_keys(config('admin_operations.permissions')),
            UserRole::MODERATOR => config('admin_operations.moderator_defaults'),
            default => [],
        };
        if (! in_array($role, [UserRole::ADMIN, UserRole::MODERATOR], true)) {
            return $defaults;
        }

        // The database version is authoritative even if an older cache fill is still in flight.
        $query = DB::table('admin_role_permissions')->where('role', $role->value);
        $version = (clone $query)->value('version');
        if ($version === null) {
            return $defaults;
        }
        $read = fn () => json_decode($query->value('permissions'), true, flags: JSON_THROW_ON_ERROR);
        try {
            return Cache::remember("admin:role:{$role->value}:{$version}", 600, $read);
        } catch (Throwable) {
            return $read();
        }
    }

    public function replace(UserRole $role, array $permissions, array $expected): void
    {
        abort_unless(in_array($role, [UserRole::ADMIN, UserRole::MODERATOR], true), 403);
        sort($permissions);
        sort($expected);
        DB::transaction(function () use ($role, $permissions, $expected) {
            DB::table('admin_role_permissions')->insertOrIgnore([
                'role' => $role->value, 'permissions' => json_encode($this->forRole($role), JSON_THROW_ON_ERROR),
            ]);
            $query = DB::table('admin_role_permissions')->where('role', $role->value);
            $current = (clone $query)->lockForUpdate()->first();
            $before = json_decode($current->permissions, true, flags: JSON_THROW_ON_ERROR);
            sort($before);
            abort_unless($before === $expected, 409, 'The permissions changed. Reload the matrix.');
            $query->update([
                'permissions' => json_encode($permissions, JSON_THROW_ON_ERROR),
                'version' => $current->version + 1,
            ]);
            AdminAudit::record('rbac', 'permissions_updated', null, null, compact('role', 'before', 'permissions'));
            unset($this->resolved[$role->value]);
        });
    }
}
