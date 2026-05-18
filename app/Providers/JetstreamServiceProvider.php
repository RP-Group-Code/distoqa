<?php

namespace App\Providers;

use App\Actions\Jetstream\AddTeamMember;
use App\Actions\Jetstream\CreateTeam;
use App\Actions\Jetstream\DeleteTeam;
use App\Actions\Jetstream\DeleteUser;
use App\Actions\Jetstream\InviteTeamMember;
use App\Actions\Jetstream\RemoveTeamMember;
use App\Actions\Jetstream\UpdateTeamName;
use Illuminate\Support\ServiceProvider;
use Laravel\Jetstream\Jetstream;

class JetstreamServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configurePermissions();

        Jetstream::createTeamsUsing(CreateTeam::class);
        Jetstream::updateTeamNamesUsing(UpdateTeamName::class);
        Jetstream::addTeamMembersUsing(AddTeamMember::class);
        Jetstream::inviteTeamMembersUsing(InviteTeamMember::class);
        Jetstream::removeTeamMembersUsing(RemoveTeamMember::class);
        Jetstream::deleteTeamsUsing(DeleteTeam::class);
        Jetstream::deleteUsersUsing(DeleteUser::class);
    }

    /**
     * Configure the roles and permissions that are available within the application.
     */
    protected function configurePermissions(): void
    {
        Jetstream::defaultApiTokenPermissions(['read']);

        Jetstream::role('power_admin', 'Power Admin', [
            'create',
            'read',
            'update',
            'delete',
        ])->description('Power Admin users can perform any action and manage all teams.');

        Jetstream::role('finance', 'Finance', [
            'read',
            'update',
        ])->description('Finance users can read and update finance-related data.');

        Jetstream::role('operations', 'Operations', [
            'read',
            'create',
            'update',
        ])->description('Operations users can manage daily operational records.');

        Jetstream::role('warehouse', 'Warehouse', [
            'read',
            'create',
            'update',
        ])->description('Warehouse users can manage stock and warehouse operations.');

        Jetstream::role('admin', 'Admin', [
            'read',
            'create',
            'update',
            'delete',
        ])->description('Admin users can manage most application resources.');

        Jetstream::role('salesman', 'Salesman', [
            'read',
            'create',
            'update',
        ])->description('Salesman users can manage sales-related data.');

        Jetstream::role('user', 'User', [
            'read',
        ])->description('User role has read-only access.');
    }
}
