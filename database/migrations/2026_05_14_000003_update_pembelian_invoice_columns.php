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
        Schema::table('pembelian_invoice_detail', function (Blueprint $table) {
            if (!Schema::hasColumn('pembelian_invoice_detail', 'hargabeli_id')) {
                $table->unsignedBigInteger('hargabeli_id')->nullable()->after('barang_id');
                $table->index('hargabeli_id');
            }

            if (!Schema::hasColumn('pembelian_invoice_detail', 'dpp')) {
                $table->decimal('dpp', 18, 2)->default(0)->after('qty');
            }

            if (!Schema::hasColumn('pembelian_invoice_detail', 'ppn')) {
                $table->decimal('ppn', 5, 2)->default(11.00)->after('dpp');
            }

            if (!Schema::hasColumn('pembelian_invoice_detail', 'total')) {
                $table->decimal('total', 18, 2)->default(0)->after('ppn');
            }
        });

        Schema::table('pembelian_invoice_head', function (Blueprint $table) {
            if (!Schema::hasColumn('pembelian_invoice_head', 'subtotal')) {
                $table->decimal('subtotal', 18, 2)->default(0)->after('status');
            }

            if (!Schema::hasColumn('pembelian_invoice_head', 'user_created')) {
                $table->foreignId('user_created')->nullable()->after('subtotal')->constrained('users')->nullOnDelete();
            }

            if (!Schema::hasColumn('pembelian_invoice_head', 'user_lastupdated')) {
                $table->foreignId('user_lastupdated')->nullable()->after('user_created')->constrained('users')->nullOnDelete();
            }

            if (!Schema::hasColumn('pembelian_invoice_head', 'user_lastdeleted')) {
                $table->foreignId('user_lastdeleted')->nullable()->after('user_lastupdated')->constrained('users')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pembelian_invoice_detail', function (Blueprint $table) {
            if (Schema::hasColumn('pembelian_invoice_detail', 'hargabeli_id')) {
                $table->dropIndex(['hargabeli_id']);
            }

            $columns = array_filter([
                Schema::hasColumn('pembelian_invoice_detail', 'hargabeli_id') ? 'hargabeli_id' : null,
                Schema::hasColumn('pembelian_invoice_detail', 'dpp') ? 'dpp' : null,
                Schema::hasColumn('pembelian_invoice_detail', 'ppn') ? 'ppn' : null,
                Schema::hasColumn('pembelian_invoice_detail', 'total') ? 'total' : null,
            ]);

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('pembelian_invoice_head', function (Blueprint $table) {
            if (Schema::hasColumn('pembelian_invoice_head', 'user_created')) {
                $table->dropConstrainedForeignId('user_created');
            }

            if (Schema::hasColumn('pembelian_invoice_head', 'user_lastupdated')) {
                $table->dropConstrainedForeignId('user_lastupdated');
            }

            if (Schema::hasColumn('pembelian_invoice_head', 'user_lastdeleted')) {
                $table->dropConstrainedForeignId('user_lastdeleted');
            }

            if (Schema::hasColumn('pembelian_invoice_head', 'subtotal')) {
                $table->dropColumn('subtotal');
            }
        });
    }
};
