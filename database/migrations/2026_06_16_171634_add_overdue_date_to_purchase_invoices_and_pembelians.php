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
        Schema::table('pembelian_invoice_head', function (Blueprint $table) {
            $table->date('overdue_date')->nullable()->after('status');
        });

        Schema::table('pembelian_head', function (Blueprint $table) {
            $table->date('overdue_date')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pembelian_invoice_head', function (Blueprint $table) {
            $table->dropColumn('overdue_date');
        });

        Schema::table('pembelian_head', function (Blueprint $table) {
            $table->dropColumn('overdue_date');
        });
    }
};
