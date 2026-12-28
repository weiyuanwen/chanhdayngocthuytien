<?php

namespace App\Support;

use App\Models\User;

final class AdminPermission
{
    public const ROLES = [
        'admin' => 'Quản trị viên',
        'editor' => 'Biên tập viên',
        'sales' => 'Nhân viên đơn hàng',
        'support' => 'Chăm sóc khách hàng',
    ];

    private const RESOURCE_ROLES = [
        'articles' => ['admin', 'editor'],
        'products' => ['admin', 'editor'],
        'storefront-entries' => ['admin', 'editor'],
        'orders' => ['admin', 'sales'],
        'consultations' => ['admin', 'support'],
        'customers' => ['admin', 'sales', 'support'],
        'messenger-contacts' => ['admin', 'sales', 'support'],
        'zalo-contacts' => ['admin', 'sales', 'support'],
        'carriers' => ['admin', 'sales'],
        'staff-members' => ['admin'],
        'google-reports' => ['admin', 'editor'],
        'homepage' => ['admin', 'editor'],
        'website-settings' => ['admin'],
    ];

    public static function role(?User $user): ?string
    {
        if (! $user) {
            return null;
        }
        if ($user->is_admin) {
            return 'admin';
        }

        return in_array($user->admin_role, ['editor', 'sales', 'support'], true) ? $user->admin_role : null;
    }

    public static function allows(?User $user, string $resource): bool
    {
        $role = self::role($user);

        return $role !== null && in_array($role, self::RESOURCE_ROLES[$resource] ?? [], true);
    }

    public static function availableFor(string $role): array
    {
        return array_keys(array_filter(self::RESOURCE_ROLES, fn (array $roles) => in_array($role, $roles, true)));
    }
}
