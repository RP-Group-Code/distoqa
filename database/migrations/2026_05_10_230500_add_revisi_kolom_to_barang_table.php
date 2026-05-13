<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->string('Kdbrg')->nullable()->after('id');
            $table->foreignId('supplier_id')->nullable()->after('satuan_id')->constrained('supplier')->nullOnDelete();
            $table->foreignId('gudang_id')->nullable()->after('supplier_id')->constrained('gudang')->nullOnDelete();
            $table->foreignId('satuan2')->nullable()->after('gudang_id')->constrained('satuan')->nullOnDelete();
            $table->foreignId('satuan3')->nullable()->after('satuan2')->constrained('satuan')->nullOnDelete();
            $table->foreignId('satuan4')->nullable()->after('satuan3')->constrained('satuan')->nullOnDelete();
            $table->decimal('isi1', 18, 2)->default(0)->after('satuan4');
            $table->decimal('isi2', 18, 2)->default(0)->after('isi1');
            $table->decimal('isi3', 18, 2)->default(0)->after('isi2');
            $table->decimal('isi4', 18, 2)->default(0)->after('isi3');
            $table->decimal('harga_beli', 18, 2)->default(0)->after('isi4');
            $table->foreignId('kdUser')->nullable()->after('harga_beli')->constrained('users')->nullOnDelete();
            $table->decimal('ppn', 8, 2)->default(0)->after('kdUser');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropForeign(['gudang_id']);
            $table->dropForeign(['satuan2']);
            $table->dropForeign(['satuan3']);
            $table->dropForeign(['satuan4']);
            $table->dropForeign(['kdUser']);

            $table->dropColumn([
                'Kdbrg',
                'supplier_id',
                'gudang_id',
                'satuan2',
                'satuan3',
                'satuan4',
                'isi1',
                'isi2',
                'isi3',
                'isi4',
                'harga_beli',
                'kdUser',
                'ppn',
            ]);
        });
    }
};
