<?php

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(RolesSeeder::class);
    })
    ->in('Feature', 'Unit');

function userWithRole(Role $role, array $attrs = []): User
{
    return User::factory()->create($attrs)->assignRole($role->value);
}

function admin(): User
{
    return userWithRole(Role::Admin);
}

function officer(): User
{
    return userWithRole(Role::Officer);
}

function agent(): User
{
    return userWithRole(Role::Agent);
}
