<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('load_barang_do', function (Blueprint $table) {
            $table->foreignId('load_barang_head_id')->constrained('load_barang_head')->cascadeOnDelete();
            $table->foreignId('delivery_head_id')->constrained('delivery_head')->restrictOnDelete();
            $table->primary(['load_barang_head_id', 'delivery_head_id']);
        });
        Schema::table('load_barang_detail', function (Blueprint $table) {
            $table->foreignId('delivery_head_id')->nullable()->constrained('delivery_head')->restrictOnDelete();
        });
        DB::transaction(function () {
            DB::table('load_barang_do')->insertUsing(['load_barang_head_id', 'delivery_head_id'],
                DB::table('load_barang_head')->select('id', 'delivery_head_id')->whereNotNull('delivery_head_id'));
            DB::table('load_barang_detail')->update(['delivery_head_id' => DB::raw(
                '(SELECT delivery_head_id FROM load_barang_head WHERE load_barang_head.id = load_barang_detail.load_barang_head_id)'
            )]);
        });
    }

    public function down(): void
    {
        Schema::table('load_barang_detail', fn (Blueprint $table) => $table->dropConstrainedForeignId('delivery_head_id'));
        Schema::dropIfExists('load_barang_do');
    }
};
