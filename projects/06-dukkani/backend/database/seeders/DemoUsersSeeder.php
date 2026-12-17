<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Seeder;

/** The demo shop + one login per role — password: "password", owner PIN: 1234 (documented in README). */
class DemoUsersSeeder extends Seeder
{
    public const USERS = [
        ['0590000001', 'صاحب الدكان (تجريبي)', 'owner@dukkani.test', Role::Owner],
        ['0590000002', 'كاشير المساء (تجريبي)', 'cashier@dukkani.test', Role::Cashier],
        ['0590000003', 'كاشير الصباح (تجريبي)', 'cashier2@dukkani.test', Role::Cashier],
    ];

    public const OWNER_PIN = '1234';

    public function run(): void
    {
        $shop = Shop::query()->firstOrCreate(['name' => 'بقالة الحارة (تجريبي)'], [
            'phone' => '0599000000',
            'address' => 'غزة - شارع تجريبي',
            'base_currency' => 'ILS',
        ]);
        if ($shop->owner_pin_hash === null) {
            $shop->setOwnerPin(self::OWNER_PIN);
        }

        foreach (self::USERS as [$phone, $name, $email, $role]) {
            $user = User::query()->updateOrCreate(['phone' => $phone], [
                'shop_id' => $shop->id,
                'name' => $name,
                'email' => $email,
                'password' => 'password',
                'is_active' => true,
            ]);
            $user->syncRoles([$role->value]);
        }
    }
}
