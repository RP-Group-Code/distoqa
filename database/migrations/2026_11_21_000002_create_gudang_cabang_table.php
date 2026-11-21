<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gudang_cabang', function (Blueprint $table) {
            $table->foreignId('gudang_id')->constrained('gudang')->cascadeOnDelete();
            $table->foreignId('cabang_id')->constrained('cabang')->cascadeOnDelete();
            $table->primary(['gudang_id', 'cabang_id']);
            $table->index(['cabang_id', 'gudang_id']);
        });

        DB::table('gudang_cabang')->insertUsing(['gudang_id', 'cabang_id'], DB::table('gudang')
            ->select('id', 'cabang_id')->whereNotNull('cabang_id'));
    }

    public function down(): void
    {
        Schema::dropIfExists('gudang_cabang');
    }
};
