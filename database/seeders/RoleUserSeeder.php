<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class RoleUserSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $users = [
                [
                    'username' => 'finance',
                    'name' => 'Finance User',
                    'email' => 'finance@distoqa.local',
                    'role' => 'Finance',
                    'password' => 'Finance1',
                ],
                [
                    'username' => 'operation',
                    'name' => 'Operation User',
                    'email' => 'operation@distoqa.local',
                    'role' => 'Operations',
                    'password' => 'Operations1',
                ],
                [
                    'username' => 'warehouse',
                    'name' => 'Warehouse User',
                    'email' => 'warehouse@distoqa.local',
                    'role' => 'Warehouse',
                    'password' => 'Warehouse1',
                ],
            ];

            foreach ($users as $userData) {
                $role = Role::query()->firstOrCreate(
                    [
                        'name' => $userData['role'],
                        'guard_name' => config('auth.defaults.guard', 'web'),
                    ]
                );

                $user = User::query()->updateOrCreate(
                    ['username' => $userData['username']],
                    [
                        'name' => $userData['name'],
                        'email' => $userData['email'],
                        'role_id' => $role->id,
                        'password' => Hash::make($userData['password']),
                        'email_verified_at' => now(),
                    ]
                );

                $team = $user->ownedTeams()->first();

                if (! $team) {
                    $team = Team::forceCreate([
                        'user_id' => $user->id,
                        'name' => $userData['name']."'s Team",
                        'personal_team' => true,
                    ]);
                }

                if (! $user->current_team_id) {
                    $user->forceFill(['current_team_id' => $team->id])->save();
                }
            }
        });
    }
}
