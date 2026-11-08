<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jabatan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 100)->unique();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->text('tanggung_jawab')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->string('nip', 100)->unique();
            $table->string('nama');
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('jabatan_id')->constrained('jabatan')->restrictOnDelete();
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('jenis_kelamin', 20)->nullable();
            $table->text('alamat')->nullable();
            $table->string('kontak', 50)->nullable();
            $table->string('email')->nullable();
            $table->date('tanggal_masuk');
            $table->decimal('salary', 18, 2)->default(0);
            $table->decimal('tunjangan', 18, 2)->default(0);
            $table->string('grade', 100)->nullable();
            $table->string('branch')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai');
        Schema::dropIfExists('jabatan');
    }
};
