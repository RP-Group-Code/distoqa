<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('load_barang_head', function (Blueprint $table) {
            $table->date('tanggal_keberangkatan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('load_barang_head', function (Blueprint $table) {
            $table->dropColumn('tanggal_keberangkatan');
        });
    }
};
