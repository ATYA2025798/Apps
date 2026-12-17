<?php

namespace App\Policies;

use App\Models\User;

/** Profit / daily reports: owner only (Gate "view-reports"). */
class ShopReportPolicy
{
    public static function viewReports(User $user): bool
    {
        return $user->is_active && $user->shop_id !== null && $user->isOwner();
    }
}
