<?php

namespace App\Support;

use App\Models\User;

/**
 * نمایش یکسان کاربر در پاسخ‌های احراز هویت (ورود با رمز، ثبت‌نام و ورود با
 * کد پیامکی) تا فرانت‌اند همیشه ساختار `user` یکسانی بگیرد.
 */
trait PresentsAuthUser
{
    /**
     * @return array<string, mixed>
     */
    protected function presentUser(User $user): array
    {
        return array_merge($user->toArray(), [
            'admin_role' => $user->adminRole(),
            'admin_role_label' => $user->adminRoleLabel(),
            'permissions' => $user->adminPermissions(),
        ]);
    }
}
