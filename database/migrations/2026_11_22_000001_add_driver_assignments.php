<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Role::findOrCreate('Driver', 'web');

        foreach (['mobil', 'load_barang_head'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->foreignId('driver_user_id')->nullable()->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['load_barang_head', 'mobil'] as $table) {
            Schema::table($table, fn (Blueprint $table) => $table->dropConstrainedForeignId('driver_user_id'));
        }
    }
};
