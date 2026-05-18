<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('load_barang_head')) {
            return;
        }

        if (!Schema::hasColumn('load_barang_head', 'delivery_head_id')) {
            Schema::table('load_barang_head', function (Blueprint $table) {
                $table->foreignId('delivery_head_id')
                    ->nullable()
                    ->after('sales_order_head_id')
                    ->constrained('delivery_head')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('load_barang_head')) {
            return;
        }

        if (Schema::hasColumn('load_barang_head', 'delivery_head_id')) {
            Schema::table('load_barang_head', function (Blueprint $table) {
                $table->dropConstrainedForeignId('delivery_head_id');
            });
        }
    }
};

