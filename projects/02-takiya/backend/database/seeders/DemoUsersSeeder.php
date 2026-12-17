<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/** One login per role — password: "password" (documented in README). */
class DemoUsersSeeder extends Seeder
{
    public const USERS = [
        ['0590000001', 'مدير التكية (تجريبي)', 'admin@takiya.test', Role::Admin],
        ['0590000002', 'مدير المطبخ (تجريبي)', 'kitchen@takiya.test', Role::KitchenManager],
        ['0590000003', 'موزّع النقطة الأولى (تجريبي)', 'distributor@takiya.test', Role::Distributor],
        ['0590000005', 'موزّع ثانٍ (تجريبي)', 'distributor2@takiya.test', Role::Distributor],
        ['0590000004', 'مانح تجريبي', 'donor@takiya.test', Role::Donor],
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
