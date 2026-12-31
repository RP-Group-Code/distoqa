<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DOCUMENTS = [
        'purchase_order_head', 'pembelian_invoice_head', 'pembelian_head', 'sales_order_head',
        'delivery_head', 'load_barang_head', 'sales_invoice_head', 'penjualan_head', 'good_stok', 'bad_stok', 'retur_stok',
    ];

    private const EXISTING_BRANCH = ['purchase_order_head', 'sales_order_head'];

    private const EXISTING_AUTHOR = ['purchase_order_head', 'sales_order_head', 'load_barang_head', 'goods_receipt_head', 'stock_movements'];

    private const MASTER_UNIQUES = [
        'jenis_barang' => ['kode'], 'group_barang' => ['kode'], 'satuan' => ['kode'], 'group_customer' => ['kode'],
        'supplier' => ['kode'], 'customer' => ['kode'], 'salesman' => ['kode'], 'jenis_mobil' => ['kode'],
        'mobil' => ['plat_nomor'], 'barang' => ['sku', 'barcode'], 'harga_beli' => ['kode_harga'], 'jabatan' => ['kode'],
    ];

    private const OTHER_TABLES = [
        'harga_jual', 'stok_barang', 'stok_kartu', 'stock_movements', 'teams', 'goods_receipt_head',
        'returjual_head', 'returbeli_head', 'piutang_customer', 'hutang_supplier', 'pay_customer_head',
        'pay_supplier_head', 'aging_piutang', 'aging_hutang', 'fakturpajak_keluaran', 'fakturpajak_masukan', 'approval_logs', 'attachments',
        'fakturpajak_returbeli', 'fakturpajak_returjual', 'rekap_pajak', 'upload_fakturpajak', 'tax_settings',
    ];

    public function up(): void
    {
        foreach ($this->tables() as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                if ($name === 'pembelian_head' && Schema::hasColumn($name, 'cabang_id')) {
                    $table->foreign('cabang_id')->references('id')->on('cabang')->restrictOnDelete();
                } elseif (! in_array($name, self::EXISTING_BRANCH, true)) {
                    $table->foreignId('cabang_id')->nullable()->constrained('cabang')->restrictOnDelete();
                }
                if (in_array($name, self::DOCUMENTS, true) && ! in_array($name, self::EXISTING_AUTHOR, true)) {
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                }
                $table->index(['cabang_id', 'id']);
                foreach (self::MASTER_UNIQUES[$name] ?? [] as $column) {
                    $table->unique(['cabang_id', $column]);
                    $table->dropUnique([$column]);
                }
            });
        }

        Schema::create('transaksi_cabang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabang_id')->constrained('cabang')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('jenis', 64);
            $table->unsignedBigInteger('dokumen_id');
            $table->timestamp('created_at')->nullable();
            $table->unique(['jenis', 'dokumen_id']);
            $table->index(['cabang_id', 'created_at', 'id']);
        });

        DB::transaction(function () {
            $palembang = DB::table('cabang')->where('kode', '0021')->whereNull('deleted_at')->value('id');
            foreach ([
                ['goods_receipt_head', 'purchase_order_head', 'purchase_order_head_id'],
                ['pembelian_invoice_head', 'purchase_order_head', 'purchase_order_head_id'],
                ['pembelian_head', 'pembelian_invoice_head', 'purchase_invoice_head_id'],
                ['delivery_head', 'sales_order_head', 'sales_order_head_id'],
                ['load_barang_head', 'delivery_head', 'delivery_head_id'],
                ['sales_invoice_head', 'load_barang_head', 'load_barang_head_id'],
                ['penjualan_head', 'sales_invoice_head', 'sales_invoice_head_id'],
                ['returjual_head', 'sales_invoice_head', 'sales_invoice_head_id'],
                ['returbeli_head', 'pembelian_invoice_head', 'pembelian_invoice_head_id'],
                ['piutang_customer', 'sales_invoice_head', 'sales_invoice_head_id'],
                ['hutang_supplier', 'pembelian_invoice_head', 'pembelian_invoice_head_id'],
                ['teams', 'users', 'user_id'],
            ] as [$child, $parent, $key]) {
                if (Schema::hasColumn($child, $key)) {
                    $source = DB::table($parent)->select('cabang_id')->whereColumn($parent.'.id', $child.'.'.$key);
                    DB::table($child)->whereNull('cabang_id')->whereNotNull($key)->update([
                        'cabang_id' => DB::raw('('.$source->toSql().')'),
                    ]);
                }
            }

            if ($palembang !== null) {
                foreach ($this->tables() as $name) {
                    DB::table($name)->whereNull('cabang_id')->update(['cabang_id' => $palembang]);
                }
                DB::table('pegawai')->whereNull('cabang_id')->update(['cabang_id' => $palembang]);
                DB::table('gudang')->whereNull('cabang_id')->whereNotExists(fn ($query) => $query->selectRaw('1')
                    ->from('gudang_cabang')->whereColumn('gudang_cabang.gudang_id', 'gudang.id'))->update(['cabang_id' => $palembang]);
                DB::table('gudang_cabang')->insertUsing(['gudang_id', 'cabang_id'], DB::table('gudang')
                    ->select('gudang.id', 'gudang.cabang_id')->whereNotNull('gudang.cabang_id')
                    ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('gudang_cabang')
                        ->whereColumn('gudang_cabang.gudang_id', 'gudang.id')->whereColumn('gudang_cabang.cabang_id', 'gudang.cabang_id')));
            }

            $this->preservePositionAssignments();

            foreach (self::DOCUMENTS as $name) {
                DB::table('transaksi_cabang')->insertUsing(['jenis', 'dokumen_id', 'cabang_id', 'created_by', 'created_at'],
                    DB::table($name)->selectRaw('? as jenis', [$name])->addSelect('id', 'cabang_id', 'created_by', 'created_at')->whereNotNull('cabang_id'));
            }
        });
    }

    public function down(): void
    {
        foreach (self::MASTER_UNIQUES as $name => $columns) {
            foreach ($columns as $column) {
                if (DB::table($name)->select($column)->whereNotNull($column)->groupBy($column)->havingRaw('COUNT(*) > 1')->exists()) {
                    throw new LogicException('Kode master yang dipakai di beberapa cabang perlu direkonsiliasi sebelum rollback.');
                }
            }
        }

        foreach (self::MASTER_UNIQUES as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($columns) {
                foreach ($columns as $column) {
                    $table->unique($column);
                    $table->dropUnique(['cabang_id', $column]);
                }
            });
        }

        Schema::dropIfExists('transaksi_cabang');
        foreach ($this->tables() as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->dropIndex(['cabang_id', 'id']);
                if (in_array($name, self::DOCUMENTS, true) && ! in_array($name, self::EXISTING_AUTHOR, true)) {
                    $table->dropConstrainedForeignId('created_by');
                }
                if ($name === 'pembelian_head') {
                    $table->dropForeign(['cabang_id']);
                } elseif (! in_array($name, self::EXISTING_BRANCH, true)) {
                    $table->dropConstrainedForeignId('cabang_id');
                }
            });
        }
    }

    private function tables(): array
    {
        return [...array_keys(self::MASTER_UNIQUES), ...self::OTHER_TABLES, ...self::DOCUMENTS];
    }

    private function preservePositionAssignments(): void
    {
        $assignments = DB::table('pegawai')->join('jabatan', 'jabatan.id', '=', 'pegawai.jabatan_id')
            ->whereNotNull('pegawai.cabang_id')->whereColumn('pegawai.cabang_id', '!=', 'jabatan.cabang_id')
            ->distinct()->get(['jabatan.*', 'pegawai.cabang_id as cabang_tujuan']);

        foreach ($assignments as $assignment) {
            $position = (array) $assignment;
            unset($position['id'], $position['cabang_tujuan']);
            $position['cabang_id'] = $assignment->cabang_tujuan;
            DB::table('jabatan')->insertOrIgnore($position);
            $positionId = DB::table('jabatan')->where('cabang_id', $assignment->cabang_tujuan)
                ->where('kode', $assignment->kode)->value('id');
            DB::table('pegawai')->where('jabatan_id', $assignment->id)->where('cabang_id', $assignment->cabang_tujuan)
                ->update(['jabatan_id' => $positionId]);
        }
    }
};
