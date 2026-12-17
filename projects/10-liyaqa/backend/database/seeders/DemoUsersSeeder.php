<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * One login per role — password: "password" (documented in README). Trainer and member accounts are
 * linked to their Trainer / Member records by LiyaqaDemoSeeder.
 */
class DemoUsersSeeder extends Seeder
{
    public const USERS = [
        ['0590000001', 'مدير النادي (تجريبي)', 'admin@liyaqa.test', Role::Admin],
        ['0590000002', 'موظف الاستقبال (تجريبي)', 'reception@liyaqa.test', Role::Reception],
        ['0590000003', 'كابتن سامي الحداد (تجريبي)', 'trainer@liyaqa.test', Role::Trainer],
        ['0590000004', 'عضو تجريبي — يوسف النجار', 'member@liyaqa.test', Role::Member],
        ['0590000005', 'عضوة تجريبية — سلمى العطار', 'member2@liyaqa.test', Role::Member],
    ];

    public function run(): void
    {
        foreach (self::USERS as [$phone, $name, $email, $role]) {
            $user = User::query()->updateOrCreate(['phone' => $phone], [
                'name' => $name,
                'email' => $email,
                'password' => 'password',
                'is_active' => true,
            ]);
            $user->syncRoles([$role->value]);
        }
    }
}
