<?php

namespace Database\Seeders;

use App\Enums\Role;

/** One demo login per role (password: "password"). Printed in README. */
final class DemoUsersSeeder
{
    public const PASSWORD = 'password';

    /** phone, name, email, role */
    public const USERS = [
        ['0590000001', 'مدير البرنامج (تجريبي)', 'admin@imar.test', Role::Admin],
        ['0590000002', 'مراجعة الجودة (تجريبي)', 'reviewer@imar.test', Role::Reviewer],
        ['0590000003', 'منسق الجهة الشريكة (تجريبي)', 'partner@imar.test', Role::Partner],
        ['0590000004', 'المهندس الميداني (تجريبي)', null, Role::Engineer],
    ];

    /** Owner portal demo: file numbers are printed by the seeder; this access code opens all three demo files. */
    public const OWNER_CODE = '123456';
}
