<?php

namespace App\Filament\Resources\Trainers\Pages;

use App\Enums\Role;
use App\Filament\Resources\Trainers\TrainerResource;
use App\Models\Trainer;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\DB;

class ManageTrainers extends ManageRecords
{
    protected static string $resource = TrainerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // A trainer is a user (login for the app, default password "password") + a trainer profile.
            CreateAction::make()->using(fn (array $data) => DB::transaction(function () use ($data) {
                $user = User::create(['name' => $data['name'], 'phone' => $data['phone'], 'password' => 'password', 'is_active' => true]);
                $user->assignRole(Role::Trainer->value);

                return Trainer::create(['user_id' => $user->id] + collect($data)->only(['specialty', 'bio', 'is_active'])->all());
            })),
        ];
    }
}
