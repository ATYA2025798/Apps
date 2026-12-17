<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** One login per role — password: "password" (documented in README). All names are fictional. */
class DemoUsersSeeder extends Seeder
{
    public const USERS = [
        ['0590000001', 'صاحب المولّد (تجريبي)', 'admin@muwalledi.test', Role::Admin],
        ['0590000002', 'المحاسبة (تجريبي)', 'accountant@muwalledi.test', Role::Accountant],
        ['0590000003', 'محصّل الخط الشرقي (تجريبي)', 'collector1@muwalledi.test', Role::Collector],
        ['0590000004', 'محصّل الخط الغربي (تجريبي)', 'collector2@muwalledi.test', Role::Collector],
        ['0590000005', 'محصّل المنظومة الشمسية (تجريبي)', 'collector3@muwalledi.test', Role::Collector],
        ['0590000010', 'مشترك تجريبي', 'subscriber@muwalledi.test', Role::Subscriber],
    ];

    public function run(): void
    {
        foreach (self::USERS as [$phone, $name, $email, $role]) {
            $user = User::query()->firstOrCreate(['phone' => $phone], [
                'name' => $name,
                'email' => $email,
                'password' => Hash::make('password'),
                'locale' => 'ar',
                'is_active' => true,
            ]);
            $user->syncRoles([$role->value]);
        }
    }
}
