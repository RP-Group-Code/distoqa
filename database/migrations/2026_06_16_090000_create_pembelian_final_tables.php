<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembelian_head', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('supplier')->restrictOnDelete();
            $table->foreignId('purchase_order_head_id')->nullable()->constrained('purchase_order_head')->nullOnDelete();
            $table->foreignId('purchase_invoice_head_id')->unique()->constrained('pembelian_invoice_head')->cascadeOnDelete();
            $table->string('doc_no')->unique();
            $table->string('status')->default('post');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pembelian_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembelian_head_id')->constrained('pembelian_head')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->decimal('dpp', 18, 2)->default(0);
            $table->decimal('ppn', 5, 2)->default(11.00);
            $table->decimal('disc', 5, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembelian_detail');
        Schema::dropIfExists('pembelian_head');
    }
};
