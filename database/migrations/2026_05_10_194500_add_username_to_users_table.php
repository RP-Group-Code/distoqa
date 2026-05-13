<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->after('name');
        });

        DB::table('users')
            ->select('id', 'name', 'email')
            ->orderBy('id')
            ->chunkById(100, function ($users): void {
                foreach ($users as $user) {
                    $base = Str::of((string) ($user->email ?: $user->name))
                        ->before('@')
                        ->lower()
                        ->replaceMatches('/[^a-z0-9_]/', '_')
                        ->trim('_')
                        ->value();

                    if ($base === '') {
                        $base = 'user';
                    }

                    $base = Str::limit($base, 40, '');
                    $candidate = $base;
                    $suffix = 1;

                    while (DB::table('users')->where('username', $candidate)->where('id', '!=', $user->id)->exists()) {
                        $candidate = Str::limit($base, 40, '').'_'.($suffix++);
                    }

                    DB::table('users')->where('id', $user->id)->update(['username' => $candidate]);
                }
            }, 'id');

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
