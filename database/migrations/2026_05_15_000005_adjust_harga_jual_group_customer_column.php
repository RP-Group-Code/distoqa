<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('group_customer')) {
            Schema::create('group_customer', function (Blueprint $table) {
                $table->id();
                $table->string('kode')->unique();
                $table->string('nama');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('harga_jual')) {
            return;
        }

        if (!Schema::hasColumn('harga_jual', 'gorup_customer_id')) {
            Schema::table('harga_jual', function (Blueprint $table) {
                $table->foreignId('gorup_customer_id')
                    ->nullable()
                    ->after('barang_id')
                    ->constrained('group_customer')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasColumn('harga_jual', 'customer_id') &&
            Schema::hasTable('customer') &&
            Schema::hasColumn('customer', 'group_customer_id')) {
            DB::statement(
                'UPDATE harga_jual hj
                 LEFT JOIN customer c ON c.id = hj.customer_id
                 SET hj.gorup_customer_id = COALESCE(hj.gorup_customer_id, c.group_customer_id)'
            );
        }

        if (Schema::hasColumn('harga_jual', 'customer_id')) {
            try {
                Schema::table('harga_jual', function (Blueprint $table) {
                    $table->dropIndex(['barang_id', 'customer_id']);
                });
            } catch (\Throwable) {
                // Index mungkin sudah tidak ada.
            }

            Schema::table('harga_jual', function (Blueprint $table) {
                $table->dropConstrainedForeignId('customer_id');
            });
        }

        try {
            Schema::table('harga_jual', function (Blueprint $table) {
                $table->index(['barang_id', 'gorup_customer_id'], 'harga_jual_barang_id_gorup_customer_id_index');
            });
        } catch (\Throwable) {
            // Index sudah ada.
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('harga_jual')) {
            return;
        }

        if (!Schema::hasColumn('harga_jual', 'customer_id')) {
            Schema::table('harga_jual', function (Blueprint $table) {
                $table->foreignId('customer_id')
                    ->nullable()
                    ->after('barang_id')
                    ->constrained('customer')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasColumn('harga_jual', 'gorup_customer_id') &&
            Schema::hasTable('customer') &&
            Schema::hasColumn('customer', 'group_customer_id')) {
            DB::statement(
                'UPDATE harga_jual hj
                 LEFT JOIN customer c ON c.group_customer_id = hj.gorup_customer_id
                 SET hj.customer_id = COALESCE(hj.customer_id, c.id)'
            );
        }

        if (Schema::hasColumn('harga_jual', 'gorup_customer_id')) {
            try {
                Schema::table('harga_jual', function (Blueprint $table) {
                    $table->dropIndex(['barang_id', 'gorup_customer_id']);
                });
            } catch (\Throwable) {
                // Index mungkin sudah tidak ada.
            }

            Schema::table('harga_jual', function (Blueprint $table) {
                $table->dropConstrainedForeignId('gorup_customer_id');
            });
        }

        try {
            Schema::table('harga_jual', function (Blueprint $table) {
                $table->index(['barang_id', 'customer_id'], 'harga_jual_barang_id_customer_id_index');
            });
        } catch (\Throwable) {
            // Index sudah ada.
        }
    }
};
