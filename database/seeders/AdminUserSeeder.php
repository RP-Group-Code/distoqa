<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $roleId = Role::query()
                ->whereRaw('LOWER(name) = ?', ['power admin'])
                ->value('id');

            $user = User::query()->updateOrCreate(
                ['username' => 'adminit'],
                [
                    'name' => 'Admin IT',
                    'email' => 'adminit@distoqa.local',
                    'role_id' => $roleId,
                    'password' => Hash::make('Adminit1'),
                    'email_verified_at' => now(),
                ]
            );

            $team = $user->ownedTeams()->first();

            if (! $team) {
                $team = Team::forceCreate([
                    'user_id' => $user->id,
                    'name' => "Admin IT's Team",
                    'personal_team' => true,
                ]);
            }

            if (! $user->current_team_id) {
                $user->forceFill(['current_team_id' => $team->id])->save();
            }
        });
    }
}
