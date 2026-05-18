<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_barang', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('group_barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_barang_id')->nullable()->constrained('jenis_barang')->nullOnDelete();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('satuan', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('group_customer', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('supplier', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cabang', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_customer_id')->nullable()->constrained('group_customer')->nullOnDelete();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('gudang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabang_id')->nullable()->constrained('cabang')->nullOnDelete();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('salesman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('jenis_mobil', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mobil', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_mobil_id')->nullable()->constrained('jenis_mobil')->nullOnDelete();
            $table->string('plat_nomor')->unique();
            $table->string('nama')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tax_settings', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->decimal('rate', 8, 4)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_barang_id')->nullable()->constrained('jenis_barang')->nullOnDelete();
            $table->foreignId('group_barang_id')->nullable()->constrained('group_barang')->nullOnDelete();
            $table->foreignId('satuan_id')->nullable()->constrained('satuan')->nullOnDelete();
            $table->string('sku')->unique();
            $table->string('barcode')->nullable()->unique();
            $table->string('nama');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('harga_jual', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->foreignId('gorup_customer_id')->nullable()->constrained('group_customer')->nullOnDelete();
            $table->decimal('harga', 18, 2)->default(0);
            $table->date('berlaku_mulai')->nullable();
            $table->date('berlaku_sampai')->nullable();
            $table->timestamps();
            $table->index(['barang_id', 'gorup_customer_id']);
        });

        Schema::create('stok_barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->foreignId('gudang_id')->constrained('gudang')->cascadeOnDelete();
            $table->decimal('qty_available', 18, 2)->default(0);
            $table->decimal('qty_reserved', 18, 2)->default(0);
            $table->decimal('qty_damaged', 18, 2)->default(0);
            $table->timestamps();
            $table->unique(['barang_id', 'gudang_id']);
        });

        Schema::create('stok_kartu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->foreignId('gudang_id')->constrained('gudang')->cascadeOnDelete();
            $table->dateTime('trx_at')->nullable();
            $table->string('trx_type')->nullable();
            $table->unsignedBigInteger('trx_id')->nullable();
            $table->decimal('qty_in', 18, 2)->default(0);
            $table->decimal('qty_out', 18, 2)->default(0);
            $table->decimal('balance', 18, 2)->default(0);
            $table->timestamps();
            $table->index(['barang_id', 'gudang_id', 'trx_at']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->foreignId('gudang_id')->constrained('gudang')->cascadeOnDelete();
            $table->string('movement_type');
            $table->string('trx_type')->nullable();
            $table->unsignedBigInteger('trx_id')->nullable();
            $table->decimal('qty_in', 18, 2)->default(0);
            $table->decimal('qty_out', 18, 2)->default(0);
            $table->decimal('balance_after', 18, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['trx_type', 'trx_id']);
            $table->index(['barang_id', 'gudang_id']);
        });

        Schema::create('good_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->foreignId('gudang_id')->constrained('gudang')->cascadeOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->timestamps();
            $table->unique(['barang_id', 'gudang_id']);
        });

        Schema::create('bad_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->foreignId('gudang_id')->constrained('gudang')->cascadeOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->timestamps();
            $table->unique(['barang_id', 'gudang_id']);
        });

        Schema::create('retur_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->foreignId('gudang_id')->constrained('gudang')->cascadeOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->timestamps();
            $table->unique(['barang_id', 'gudang_id']);
        });

        Schema::create('purchase_order_head', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('supplier')->restrictOnDelete();
            $table->foreignId('cabang_id')->nullable()->constrained('cabang')->nullOnDelete();
            $table->string('doc_no')->unique();
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_order_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_head_id')->constrained('purchase_order_head')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->decimal('dpp', 18, 2)->default(0);
            $table->decimal('ppn', 5, 2)->default(11.00);
            $table->decimal('disc', 5, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('goods_receipt_head', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_head_id')->constrained('purchase_order_head')->restrictOnDelete();
            $table->foreignId('gudang_id')->constrained('gudang')->restrictOnDelete();
            $table->string('doc_no')->unique();
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('goods_receipt_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_head_id')->constrained('goods_receipt_head')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('pembelian_invoice_head', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('supplier')->restrictOnDelete();
            $table->foreignId('purchase_order_head_id')->nullable()->constrained('purchase_order_head')->nullOnDelete();
            $table->string('doc_no')->unique();
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pembelian_invoice_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembelian_invoice_head_id')->constrained('pembelian_invoice_head')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->unsignedBigInteger('hargabeli_id')->nullable();
            $table->decimal('qty', 18, 2)->default(0);
            $table->decimal('dpp', 18, 2)->default(0);
            $table->decimal('ppn', 5, 2)->default(11.00);
            $table->decimal('disc', 5, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->timestamps();
            $table->index('hargabeli_id');
        });

        Schema::create('sales_order_head', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customer')->restrictOnDelete();
            $table->foreignId('salesman_id')->nullable()->constrained('salesman')->nullOnDelete();
            $table->foreignId('cabang_id')->nullable()->constrained('cabang')->nullOnDelete();
            $table->string('doc_no')->unique();
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sales_order_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_head_id')->constrained('sales_order_head')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->decimal('dpp', 18, 2)->default(0);
            $table->decimal('ppn', 5, 2)->default(11.00);
            $table->decimal('disc', 5, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('load_barang_head', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_head_id')->constrained('sales_order_head')->restrictOnDelete();
            $table->foreignId('gudang_id')->constrained('gudang')->restrictOnDelete();
            $table->foreignId('mobil_id')->nullable()->constrained('mobil')->nullOnDelete();
            $table->string('doc_no')->unique();
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('load_barang_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('load_barang_head_id')->constrained('load_barang_head')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('delivery_head', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_head_id')->constrained('sales_order_head')->restrictOnDelete();
            $table->foreignId('load_barang_head_id')->nullable()->constrained('load_barang_head')->nullOnDelete();
            $table->string('doc_no')->unique();
            $table->string('status')->default('ready');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('delivery_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_head_id')->constrained('delivery_head')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('penjualan_head', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customer')->restrictOnDelete();
            $table->foreignId('sales_order_head_id')->nullable()->constrained('sales_order_head')->nullOnDelete();
            $table->string('doc_no')->unique();
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('penjualan_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjualan_head_id')->constrained('penjualan_head')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->decimal('dpp', 18, 2)->default(0);
            $table->decimal('ppn', 5, 2)->default(11.00);
            $table->decimal('disc', 5, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('sales_invoice_head', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customer')->restrictOnDelete();
            $table->foreignId('penjualan_head_id')->nullable()->constrained('penjualan_head')->nullOnDelete();
            $table->string('doc_no')->unique();
            $table->string('payment_status')->default('unpaid');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sales_invoice_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_invoice_head_id')->constrained('sales_invoice_head')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->decimal('dpp', 18, 2)->default(0);
            $table->decimal('ppn', 5, 2)->default(11.00);
            $table->decimal('disc', 5, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('returjual_head', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_invoice_head_id')->constrained('sales_invoice_head')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customer')->restrictOnDelete();
            $table->string('doc_no')->unique();
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('returjual_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('returjual_head_id')->constrained('returjual_head')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->decimal('dpp', 18, 2)->default(0);
            $table->decimal('ppn', 5, 2)->default(11.00);
            $table->decimal('total', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('returbeli_head', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembelian_invoice_head_id')->constrained('pembelian_invoice_head')->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('supplier')->restrictOnDelete();
            $table->string('doc_no')->unique();
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('returbeli_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('returbeli_head_id')->constrained('returbeli_head')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->decimal('dpp', 18, 2)->default(0);
            $table->decimal('ppn', 5, 2)->default(11.00);
            $table->decimal('total', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('piutang_customer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customer')->restrictOnDelete();
            $table->foreignId('sales_invoice_head_id')->nullable()->constrained('sales_invoice_head')->nullOnDelete();
            $table->decimal('amount', 18, 2)->default(0);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('hutang_supplier', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('supplier')->restrictOnDelete();
            $table->foreignId('pembelian_invoice_head_id')->nullable()->constrained('pembelian_invoice_head')->nullOnDelete();
            $table->decimal('amount', 18, 2)->default(0);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('pay_customer_head', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customer')->restrictOnDelete();
            $table->string('doc_no')->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pay_customer_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pay_customer_head_id')->constrained('pay_customer_head')->cascadeOnDelete();
            $table->foreignId('sales_invoice_head_id')->nullable()->constrained('sales_invoice_head')->nullOnDelete();
            $table->decimal('amount', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('pay_supplier_head', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('supplier')->restrictOnDelete();
            $table->string('doc_no')->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pay_supplier_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pay_supplier_head_id')->constrained('pay_supplier_head')->cascadeOnDelete();
            $table->foreignId('pembelian_invoice_head_id')->nullable()->constrained('pembelian_invoice_head')->nullOnDelete();
            $table->decimal('amount', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('aging_piutang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customer')->restrictOnDelete();
            $table->date('as_of_date')->nullable();
            $table->decimal('total', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('aging_hutang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('supplier')->restrictOnDelete();
            $table->date('as_of_date')->nullable();
            $table->decimal('total', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('fakturpajak_keluaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_invoice_head_id')->nullable()->constrained('sales_invoice_head')->nullOnDelete();
            $table->string('nomor')->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('fakturpajak_masukan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembelian_invoice_head_id')->nullable()->constrained('pembelian_invoice_head')->nullOnDelete();
            $table->string('nomor')->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('fakturpajak_returbeli', function (Blueprint $table) {
            $table->id();
            $table->foreignId('returbeli_head_id')->nullable()->constrained('returbeli_head')->nullOnDelete();
            $table->string('nomor')->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('fakturpajak_returjual', function (Blueprint $table) {
            $table->id();
            $table->foreignId('returjual_head_id')->nullable()->constrained('returjual_head')->nullOnDelete();
            $table->string('nomor')->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rekap_pajak', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('bulan')->nullable();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->decimal('total_keluaran', 18, 2)->default(0);
            $table->decimal('total_masukan', 18, 2)->default(0);
            $table->timestamps();
            $table->unique(['bulan', 'tahun']);
        });

        Schema::create('upload_fakturpajak', function (Blueprint $table) {
            $table->id();
            $table->string('document_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('file_path');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('approval_logs', function (Blueprint $table) {
            $table->id();
            $table->string('module');
            $table->unsignedBigInteger('reference_id');
            $table->string('status_from')->nullable();
            $table->string('status_to')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['module', 'reference_id']);
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->string('module');
            $table->unsignedBigInteger('reference_id');
            $table->string('file_name');
            $table->string('file_path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['module', 'reference_id']);
        });

        Schema::create('numbering_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('module')->unique();
            $table->string('prefix')->nullable();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('numbering_sequences');
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('approval_logs');
        Schema::dropIfExists('upload_fakturpajak');
        Schema::dropIfExists('rekap_pajak');
        Schema::dropIfExists('fakturpajak_returjual');
        Schema::dropIfExists('fakturpajak_returbeli');
        Schema::dropIfExists('fakturpajak_masukan');
        Schema::dropIfExists('fakturpajak_keluaran');
        Schema::dropIfExists('aging_hutang');
        Schema::dropIfExists('aging_piutang');
        Schema::dropIfExists('pay_supplier_detail');
        Schema::dropIfExists('pay_supplier_head');
        Schema::dropIfExists('pay_customer_detail');
        Schema::dropIfExists('pay_customer_head');
        Schema::dropIfExists('hutang_supplier');
        Schema::dropIfExists('piutang_customer');
        Schema::dropIfExists('returbeli_detail');
        Schema::dropIfExists('returbeli_head');
        Schema::dropIfExists('returjual_detail');
        Schema::dropIfExists('returjual_head');
        Schema::dropIfExists('sales_invoice_detail');
        Schema::dropIfExists('sales_invoice_head');
        Schema::dropIfExists('penjualan_detail');
        Schema::dropIfExists('penjualan_head');
        Schema::dropIfExists('delivery_detail');
        Schema::dropIfExists('delivery_head');
        Schema::dropIfExists('load_barang_detail');
        Schema::dropIfExists('load_barang_head');
        Schema::dropIfExists('sales_order_detail');
        Schema::dropIfExists('sales_order_head');
        Schema::dropIfExists('pembelian_invoice_detail');
        Schema::dropIfExists('pembelian_invoice_head');
        Schema::dropIfExists('goods_receipt_detail');
        Schema::dropIfExists('goods_receipt_head');
        Schema::dropIfExists('purchase_order_detail');
        Schema::dropIfExists('purchase_order_head');
        Schema::dropIfExists('retur_stok');
        Schema::dropIfExists('bad_stok');
        Schema::dropIfExists('good_stok');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stok_kartu');
        Schema::dropIfExists('stok_barang');
        Schema::dropIfExists('harga_jual');
        Schema::dropIfExists('barang');
        Schema::dropIfExists('tax_settings');
        Schema::dropIfExists('mobil');
        Schema::dropIfExists('jenis_mobil');
        Schema::dropIfExists('salesman');
        Schema::dropIfExists('gudang');
        Schema::dropIfExists('customer');
        Schema::dropIfExists('cabang');
        Schema::dropIfExists('supplier');
        Schema::dropIfExists('group_customer');
        Schema::dropIfExists('satuan');
        Schema::dropIfExists('group_barang');
        Schema::dropIfExists('jenis_barang');
    }
};
