<?php

namespace Database\Seeders;

use App\Enums\Role;

/** One demo login per role (password: "password"). Printed in README. */
final class DemoUsersSeeder
{
    public const PASSWORD = 'password';

    public const USERS = [
        ['0590000001', 'مدير الشركة (تجريبي)', 'admin@wassel.test', Role::Admin],
        ['0590000002', 'الموزّع (تجريبي)', 'dispatch@wassel.test', Role::Dispatcher],
        ['0590000003', 'صاحب المتجر (تجريبي)', 'merchant@wassel.test', Role::Merchant],
        ['0590000004', 'السائق (تجريبي)', null, Role::Driver],
    ];
}
