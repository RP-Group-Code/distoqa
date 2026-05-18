<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('retur_stok')) {
            return;
        }

        Schema::create('retur_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->foreignId('gudang_id')->constrained('gudang')->cascadeOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->timestamps();
            $table->unique(['barang_id', 'gudang_id']);
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('retur_stok')) {
            return;
        }

        Schema::dropIfExists('retur_stok');
    }
};

