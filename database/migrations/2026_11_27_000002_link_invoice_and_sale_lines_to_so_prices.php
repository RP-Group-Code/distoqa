<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['sales_invoice_detail', 'penjualan_detail'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('sales_order_detail_id')->nullable()->constrained('sales_order_detail')->restrictOnDelete();
                $table->decimal('unit_price', 18, 2)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['penjualan_detail', 'sales_invoice_detail'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('sales_order_detail_id');
                $table->dropColumn('unit_price');
            });
        }
    }
};
