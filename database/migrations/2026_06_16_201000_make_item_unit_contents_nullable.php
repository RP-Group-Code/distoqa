<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('barang', function (Blueprint $table) {
                $table->decimal('isi1', 18, 2)->nullable()->change();
                $table->decimal('isi2', 18, 2)->nullable()->change();
                $table->decimal('isi3', 18, 2)->nullable()->change();
                $table->decimal('isi4', 18, 2)->nullable()->change();
            });
        } else {
            foreach (['isi1', 'isi2', 'isi3', 'isi4'] as $column) {
                DB::statement("ALTER TABLE barang MODIFY {$column} DECIMAL(18, 2) NULL");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('barang', function (Blueprint $table) {
                $table->decimal('isi1', 18, 2)->nullable(false)->default(0)->change();
                $table->decimal('isi2', 18, 2)->nullable(false)->default(0)->change();
                $table->decimal('isi3', 18, 2)->nullable(false)->default(0)->change();
                $table->decimal('isi4', 18, 2)->nullable(false)->default(0)->change();
            });
        } else {
            foreach (['isi1', 'isi2', 'isi3', 'isi4'] as $column) {
                DB::statement("UPDATE barang SET {$column} = 0 WHERE {$column} IS NULL");
                DB::statement("ALTER TABLE barang MODIFY {$column} DECIMAL(18, 2) NOT NULL DEFAULT 0");
            }
        }
    }
};
