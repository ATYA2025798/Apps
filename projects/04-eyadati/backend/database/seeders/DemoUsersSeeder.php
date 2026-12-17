<?php

namespace Database\Seeders;

use App\Enums\Role;

/** One login per role — password: "password" (documented in README). Created by EyadatiDemoSeeder. */
final class DemoUsersSeeder
{
    /** phone, name, email, role */
    public const USERS = [
        ['0590000001', 'مديرة العيادة (تجريبي)', 'admin@eyadati.test', Role::ClinicAdmin],
        ['0590000002', 'موظفة الاستقبال (تجريبي)', 'reception@eyadati.test', Role::Receptionist],
        ['0590000003', 'د. سامي الحلبي (تجريبي)', 'doctor@eyadati.test', Role::Doctor],
        ['0590000004', 'مريض تجريبي', null, Role::Patient],
    ];
}
