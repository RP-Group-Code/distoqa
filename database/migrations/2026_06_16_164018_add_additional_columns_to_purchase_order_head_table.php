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
        Schema::table('purchase_order_head', function (Blueprint $table) {
            $table->date('due_date')->nullable();
            $table->decimal('total_dpp', 15, 2)->default(0);
            $table->decimal('total_ppn', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->string('currency', 10)->default('IDR');
            $table->string('payment_term', 50)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_order_head', function (Blueprint $table) {
            $table->dropColumn([
                'due_date',
                'total_dpp',
                'total_ppn',
                'grand_total',
                'currency',
                'payment_term',
            ]);
        });
    }
};
