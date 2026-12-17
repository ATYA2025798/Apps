<?php

namespace Database\Seeders;

use App\Enums\Role;

/** One login per role — password: "password" (documented in README). Created by SiyanatiDemoSeeder. */
final class DemoUsersSeeder
{
    /** phone, name, email, role */
    public const USERS = [
        ['0590000001', 'صاحب المحل (تجريبي)', 'owner@siyanati.test', Role::Owner],
        ['0590000002', 'موظفة الاستقبال (تجريبي)', 'reception@siyanati.test', Role::Receptionist],
        ['0590000003', 'الفني سامي (تجريبي)', 'tech@siyanati.test', Role::Technician],
        ['0590000004', 'الفني رامي (تجريبي)', 'tech2@siyanati.test', Role::Technician],
        ['0590000005', 'الفني وسيم (تجريبي)', 'tech3@siyanati.test', Role::Technician],
    ];
}
