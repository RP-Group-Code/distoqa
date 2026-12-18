<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_activity_sessions', function (Blueprint $table) {
            $table->id();
            $table->char('session_key', 64)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cabang_id')->nullable()->constrained('cabang')->restrictOnDelete();
            $table->string('username')->nullable();
            $table->string('nama');
            $table->dateTime('started_at');
            $table->dateTime('login_at')->nullable();
            $table->dateTime('last_seen_at');
            $table->dateTime('expires_at');
            $table->dateTime('ended_at')->nullable();
            $table->dateTime('logout_at')->nullable();
            $table->string('end_reason', 20)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->dateTime('location_reported_at')->nullable();
            $table->unsignedTinyInteger('battery')->nullable();
            $table->dateTime('battery_reported_at')->nullable();
            $table->timestamps();
            $table->index(['cabang_id', 'user_id', 'id']);
            $table->index(['user_id', 'location_reported_at']);
            $table->index(['user_id', 'battery_reported_at']);
        });

        Schema::create('user_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cabang_id')->nullable()->constrained('cabang')->restrictOnDelete();
            $table->foreignId('user_activity_session_id')->nullable()->constrained('user_activity_sessions')->nullOnDelete();
            $table->string('username')->nullable();
            $table->string('nama');
            $table->string('kind', 20);
            $table->string('action', 100);
            $table->string('document_type', 64)->nullable();
            $table->unsignedBigInteger('document_id')->nullable();
            $table->string('document_no')->nullable();
            $table->string('status', 30)->nullable();
            $table->dateTime('occurred_at');
            $table->index(['cabang_id', 'user_id', 'id']);
            $table->index(['user_id', 'kind', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_activity_logs');
        Schema::dropIfExists('user_activity_sessions');
    }
};
