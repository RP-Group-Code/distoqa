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
                    ->after('id')
                    ->constrained('delivery_head')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasColumn('load_barang_head', 'sales_order_head_id')) {
            Schema::table('load_barang_head', function (Blueprint $table) {
                try {
                    $table->dropForeign(['sales_order_head_id']);
                } catch (\Throwable $exception) {
                    // Abaikan jika foreign key sudah tidak ada.
                }
            });

            Schema::table('load_barang_head', function (Blueprint $table) {
                $table->dropColumn('sales_order_head_id');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('load_barang_head')) {
            return;
        }

        if (!Schema::hasColumn('load_barang_head', 'sales_order_head_id')) {
            Schema::table('load_barang_head', function (Blueprint $table) {
                $table->foreignId('sales_order_head_id')
                    ->nullable()
                    ->after('delivery_head_id')
                    ->constrained('sales_order_head')
                    ->nullOnDelete();
            });
        }
    }
};

