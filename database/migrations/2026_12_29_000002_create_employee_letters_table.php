<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('employee_letters', function (Blueprint $table) {
            $table->id();
            $table->uuid('verification_token')->unique();
            $table->string('number', 80)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('cabang_id')->constrained('cabang')->restrictOnDelete();
            $table->string('creator_name');
            $table->string('company_name');
            $table->string('type', 30);
            $table->string('recipient');
            $table->string('subject');
            $table->string('attachment')->nullable();
            $table->date('leave_start')->nullable();
            $table->date('leave_end')->nullable();
            $table->text('body');
            $table->mediumText('signature_png');
            $table->string('status', 20)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('approver_name')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['cabang_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_letters');
    }
};
