<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/** One login per role — password: "password" (documented in README). */
class DemoUsersSeeder extends Seeder
{
    public const USERS = [
        ['0590000001', 'مدير الجمعية (تجريبي)', 'admin@kafala.test', Role::Admin],
        ['0590000002', 'موظفة الكفالات (تجريبي)', 'officer@kafala.test', Role::Officer],
        ['0590000003', 'الوسيط الميداني (تجريبي)', 'agent@kafala.test', Role::Agent],
        ['0590000005', 'وسيط ميداني ثانٍ (تجريبي)', 'agent2@kafala.test', Role::Agent],
        ['0590000004', 'كافل تجريبي', 'sponsor@kafala.test', Role::Sponsor],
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
