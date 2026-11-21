<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_pegawai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai')->restrictOnDelete();
            $table->string('nama_pegawai');
            $table->string('jenis', 20);
            $table->string('arah', 10)->nullable();
            $table->foreignId('cabang_asal_id')->constrained('cabang')->restrictOnDelete();
            $table->foreignId('cabang_tujuan_id')->constrained('cabang')->restrictOnDelete();
            $table->string('cabang_asal_nama');
            $table->string('cabang_tujuan_nama');
            $table->foreignId('jabatan_asal_id')->constrained('jabatan')->restrictOnDelete();
            $table->foreignId('jabatan_tujuan_id')->constrained('jabatan')->restrictOnDelete();
            $table->string('jabatan_asal_nama');
            $table->string('jabatan_tujuan_nama');
            $table->string('kategori_asal', 30);
            $table->string('kategori_tujuan', 30);
            $table->unsignedTinyInteger('grade_asal');
            $table->unsignedTinyInteger('grade_tujuan');
            $table->string('nip_lama', 100)->index();
            $table->string('nip_baru', 100)->index();
            $table->text('alasan');
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_pemroses');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_pegawai');
    }
};
