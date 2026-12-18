<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabang_id')->constrained('cabang')->restrictOnDelete();
            $table->foreignId('sales_order_head_id')->constrained('sales_order_head')->restrictOnDelete();
            $table->foreignId('delivery_head_id')->constrained('delivery_head')->restrictOnDelete();
            $table->foreignId('load_barang_head_id')->constrained('load_barang_head')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('doc_no')->unique();
            $table->uuid('submission_key')->unique();
            $table->dateTime('received_at');
            $table->string('recipient', 150);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['cabang_id', 'sales_order_head_id']);
        });
        Schema::create('delivery_receipt_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_receipt_id')->constrained('delivery_receipts')->restrictOnDelete();
            $table->foreignId('sales_order_detail_id')->constrained('sales_order_detail')->restrictOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('qty', 18, 2);
            $table->unique(['delivery_receipt_id', 'sales_order_detail_id'], 'receipt_source_line_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_receipt_lines');
        Schema::dropIfExists('delivery_receipts');
    }
};
