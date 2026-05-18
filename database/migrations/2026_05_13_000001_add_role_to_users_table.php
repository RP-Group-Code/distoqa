<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'role_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('role_id')->nullable()->after('email');
            });
        }

        if (!Schema::hasTable('roles')) {
            return;
        }

        $guard = config('auth.defaults.guard', 'web');
        $now = now();

        foreach (['Power Admin', 'Finance', 'Operations', 'Warehouse', 'Admin', 'Salesman', 'User'] as $roleName) {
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

        $rolesByName = DB::table('roles')
            ->select('id', 'name')
            ->get()
            ->mapWithKeys(fn ($role) => [strtolower(trim((string) $role->name)) => (int) $role->id]);

        if ($rolesByName->isEmpty()) {
            return;
        }

        if (Schema::hasColumn('users', 'role')) {
            DB::table('users')
                ->select('id', 'role')
                ->whereNull('role_id')
                ->whereNotNull('role')
                ->where('role', '!=', '')
                ->orderBy('id')
                ->chunkById(200, function ($users) use ($rolesByName) {
                    foreach ($users as $user) {
                        $roleId = $rolesByName[strtolower(trim((string) $user->role))] ?? null;
                        if ($roleId) {
                            DB::table('users')->where('id', $user->id)->update(['role_id' => $roleId]);
                        }
                    }
                });
        }

        $defaultRoleId = $rolesByName['user'] ?? null;

        if ($defaultRoleId) {
            DB::table('users')
                ->whereNull('role_id')
                ->update(['role_id' => $defaultRoleId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'role_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role_id');
            });
        }
    }
};
