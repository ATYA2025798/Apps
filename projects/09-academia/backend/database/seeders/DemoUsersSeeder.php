<?php

namespace Database\Seeders;

use App\Enums\Role;

/** One login per role — password: "password" (documented in README). Created by AcademiaDemoSeeder. */
final class DemoUsersSeeder
{
    /** phone, name, email, role */
    public const USERS = [
        ['0590000001', 'مدير الأكاديمية (تجريبي)', 'admin@academia.test', Role::Admin],
        ['0590000002', 'مسؤولة التسجيل (تجريبي)', 'registrar@academia.test', Role::Registrar],
        ['0590000003', 'م. سامي الحلبي (تجريبي)', 'trainer@academia.test', Role::Trainer],
        ['0590000004', 'طالب تجريبي', null, Role::Student],
    ];
}
