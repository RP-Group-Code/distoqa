<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->boolean('track_expiry')->default(false);
            $table->unsignedSmallInteger('shelf_life_days')->nullable();
        });

        Schema::create('barang_batch', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->string('batch_no', 100);
            $table->date('expiry_date')->nullable();
            $table->timestamps();
            $table->unique(['barang_id', 'batch_no']);
            $table->index(['barang_id', 'expiry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_batch');

        Schema::table('barang', function (Blueprint $table) {
            $table->dropColumn(['track_expiry', 'shelf_life_days']);
        });
    }
};
