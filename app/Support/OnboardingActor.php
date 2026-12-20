<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\Staff;

class OnboardingActor
{
    /**
     * @return array{type: string, id: int, name: string, guard: string}
     */
    public static function current(): array
    {
        $admin = auth('admin')->user();
        if ($admin instanceof Admin) {
            return [
                'type' => $admin->getMorphClass(),
                'id' => (int) $admin->getKey(),
                'name' => (string) $admin->name,
                'guard' => 'admin',
            ];
        }

        $staff = auth('staff')->user();
        if ($staff instanceof Staff) {
            return [
                'type' => $staff->getMorphClass(),
                'id' => (int) $staff->getKey(),
                'name' => (string) $staff->name,
                'guard' => 'staff',
            ];
        }

        abort(403);
    }

    public static function canManage(): bool
    {
        return auth('admin')->check() || auth('staff')->check();
    }
}
