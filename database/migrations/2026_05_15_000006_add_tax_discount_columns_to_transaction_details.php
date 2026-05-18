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
        $this->addColumnsWithDiscount('purchase_order_detail');
        $this->addColumnsWithDiscount('pembelian_invoice_detail', true);
        $this->addColumnsWithDiscount('sales_order_detail');
        $this->addColumnsWithDiscount('penjualan_detail');
        $this->addColumnsWithDiscount('sales_invoice_detail');
        $this->addColumnsWithoutDiscount('returjual_detail');
        $this->addColumnsWithoutDiscount('returbeli_detail');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->dropColumns('purchase_order_detail', ['dpp', 'ppn', 'disc', 'total']);
        $this->dropColumns('pembelian_invoice_detail', ['hargabeli_id', 'dpp', 'ppn', 'disc', 'total']);
        $this->dropColumns('sales_order_detail', ['dpp', 'ppn', 'disc', 'total']);
        $this->dropColumns('penjualan_detail', ['dpp', 'ppn', 'disc', 'total']);
        $this->dropColumns('sales_invoice_detail', ['dpp', 'ppn', 'disc', 'total']);
        $this->dropColumns('returjual_detail', ['dpp', 'ppn', 'total']);
        $this->dropColumns('returbeli_detail', ['dpp', 'ppn', 'total']);
    }

    private function addColumnsWithDiscount(string $table, bool $includeHargaBeli = false): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $tableBlueprint) use ($table, $includeHargaBeli): void {
            if ($includeHargaBeli && !Schema::hasColumn($table, 'hargabeli_id')) {
                $tableBlueprint->unsignedBigInteger('hargabeli_id')->nullable()->after('barang_id');
                $tableBlueprint->index('hargabeli_id');
            }

            if (!Schema::hasColumn($table, 'dpp')) {
                $tableBlueprint->decimal('dpp', 18, 2)->default(0)->after('qty');
            }

            if (!Schema::hasColumn($table, 'ppn')) {
                $tableBlueprint->decimal('ppn', 5, 2)->default(11.00)->after('dpp');
            }

            if (!Schema::hasColumn($table, 'disc')) {
                $tableBlueprint->decimal('disc', 5, 2)->default(0)->after('ppn');
            }

            if (!Schema::hasColumn($table, 'total')) {
                $tableBlueprint->decimal('total', 18, 2)->default(0)->after('disc');
            }
        });
    }

    private function addColumnsWithoutDiscount(string $table): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $tableBlueprint) use ($table): void {
            if (!Schema::hasColumn($table, 'dpp')) {
                $tableBlueprint->decimal('dpp', 18, 2)->default(0)->after('qty');
            }

            if (!Schema::hasColumn($table, 'ppn')) {
                $tableBlueprint->decimal('ppn', 5, 2)->default(11.00)->after('dpp');
            }

            if (!Schema::hasColumn($table, 'total')) {
                $tableBlueprint->decimal('total', 18, 2)->default(0)->after('ppn');
            }
        });
    }

    /**
     * @param list<string> $columns
     */
    private function dropColumns(string $table, array $columns): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $tableBlueprint) use ($table, $columns): void {
            if (in_array('hargabeli_id', $columns, true) && Schema::hasColumn($table, 'hargabeli_id')) {
                try {
                    $tableBlueprint->dropIndex(['hargabeli_id']);
                } catch (\Throwable) {
                    // Index mungkin sudah tidak ada.
                }
            }

            $dropColumns = array_filter($columns, fn (string $column): bool => Schema::hasColumn($table, $column));

            if (!empty($dropColumns)) {
                $tableBlueprint->dropColumn($dropColumns);
            }
        });
    }
};
