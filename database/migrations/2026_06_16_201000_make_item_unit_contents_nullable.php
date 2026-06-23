<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['isi1', 'isi2', 'isi3', 'isi4'] as $column) {
            DB::statement("ALTER TABLE barang MODIFY {$column} DECIMAL(18, 2) NULL");
        }
    }

    public function down(): void
    {
        foreach (['isi1', 'isi2', 'isi3', 'isi4'] as $column) {
            DB::statement("UPDATE barang SET {$column} = 0 WHERE {$column} IS NULL");
            DB::statement("ALTER TABLE barang MODIFY {$column} DECIMAL(18, 2) NOT NULL DEFAULT 0");
        }
    }
};
