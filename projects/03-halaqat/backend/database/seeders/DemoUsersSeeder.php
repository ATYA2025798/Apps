<?php

namespace Database\Seeders;

use App\Enums\Role;

/** One login per role — password: "password" (documented in README). Created by HalaqatDemoSeeder. */
final class DemoUsersSeeder
{
    /** phone, name, email, role */
    public const USERS = [
        ['0590000001', 'مدير النظام (تجريبي)', 'admin@halaqat.test', Role::Admin],
        ['0590000002', 'مدير مركز النور (تجريبي)', 'manager@halaqat.test', Role::CenterManager],
        ['0590000003', 'مشرف مركز النور (تجريبي)', 'supervisor@halaqat.test', Role::Supervisor],
        ['0590000004', 'معلم حلقة أبي بكر (تجريبي)', 'teacher@halaqat.test', Role::Teacher],
        ['0590000005', 'ولي أمر تجريبي', null, Role::Parent],
    ];
}
