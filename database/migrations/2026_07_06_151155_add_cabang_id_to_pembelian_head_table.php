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
        if (Schema::hasColumn('pembelian_head', 'cabang_id')) {
            return;
        }

        Schema::table('pembelian_head', function (Blueprint $table) {
            $table->unsignedBigInteger('cabang_id')->nullable()->after('supplier_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The branch migration may have run before this migration.
        if (! Schema::hasColumn('pembelian_head', 'cabang_id')
            || collect(Schema::getForeignKeys('pembelian_head'))->contains('columns', ['cabang_id'])) {
            return;
        }

        Schema::table('pembelian_head', function (Blueprint $table) {
            $table->dropColumn('cabang_id');
        });
    }
};
