<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->withPersonalTeam()->create();

        $this->call(AdminUserSeeder::class);
        $this->call(RoleUserSeeder::class);
        $this->call(MasterDummyDataSeeder::class);
        $this->call(DistributionStockCatalogSeeder::class);

        $user = User::query()->updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'username' => 'testuser',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $team = $user->ownedTeams()->first();

        if (! $team) {
            $team = Team::forceCreate([
                'user_id' => $user->id,
                'name' => "Test User's Team",
                'personal_team' => true,
            ]);
        }

        if (! $user->current_team_id) {
            $user->forceFill(['current_team_id' => $team->id])->save();
        }
    }
}
