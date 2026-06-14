<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier', function (Blueprint $table) {
            $table->string('status', 20)->default('inactive')->after('nama');
        });

        Schema::table('gudang', function (Blueprint $table) {
            $table->string('status', 20)->default('inactive')->after('nama');
        });

        Schema::table('mobil', function (Blueprint $table) {
            $table->string('status', 20)->default('active')->after('nama');
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->string('status', 20)->default('active')->after('nama');
        });

        DB::table('supplier')->update(['status' => 'active']);
        DB::table('gudang')->update(['status' => 'active']);
        DB::table('mobil')->update(['status' => 'active']);
        DB::table('barang')->update(['status' => 'active']);
        DB::table('customer')->whereIn('status', ['blocked', 'inactive'])->update(['status' => 'inactive']);
        DB::table('customer')->whereNull('status')->orWhere('status', '')->update(['status' => 'active']);
    }

    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('mobil', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('gudang', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('supplier', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
