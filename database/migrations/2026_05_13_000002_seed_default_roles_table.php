<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('roles')) {
            return;
        }

        $now = now();
        $guard = config('auth.defaults.guard', 'web');

        $roles = [
            'Power Admin',
            'Finance',
            'Operations',
            'Warehouse',
            'Admin',
            'Salesman',
            'User',
        ];

        foreach ($roles as $roleName) {
            DB::table('roles')->updateOrInsert(
                [
                    'name' => $roleName,
                    'guard_name' => $guard,
                ],
                [
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('roles')) {
            return;
        }

        DB::table('roles')
            ->whereIn('name', ['Power Admin', 'Finance', 'Operations', 'Warehouse', 'Admin', 'Salesman', 'User'])
            ->delete();
    }
};

