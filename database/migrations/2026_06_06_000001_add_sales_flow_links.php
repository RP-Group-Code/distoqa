<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_invoice_head', function (Blueprint $table) {
            if (!Schema::hasColumn('sales_invoice_head', 'load_barang_head_id')) {
                $table->foreignId('load_barang_head_id')
                    ->nullable()
                    ->after('customer_id')
                    ->constrained('load_barang_head')
                    ->nullOnDelete();
            }
        });

        Schema::table('penjualan_head', function (Blueprint $table) {
            if (!Schema::hasColumn('penjualan_head', 'sales_invoice_head_id')) {
                $table->foreignId('sales_invoice_head_id')
                    ->nullable()
                    ->after('customer_id')
                    ->constrained('sales_invoice_head')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('penjualan_head', function (Blueprint $table) {
            if (Schema::hasColumn('penjualan_head', 'sales_invoice_head_id')) {
                $table->dropConstrainedForeignId('sales_invoice_head_id');
            }
        });

        Schema::table('sales_invoice_head', function (Blueprint $table) {
            if (Schema::hasColumn('sales_invoice_head', 'load_barang_head_id')) {
                $table->dropConstrainedForeignId('load_barang_head_id');
            }
        });
    }
};
